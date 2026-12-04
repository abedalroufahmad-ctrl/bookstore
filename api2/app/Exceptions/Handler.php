<?php

namespace App\Exceptions;

use App\Http\Middleware\SetLocaleFromAcceptLanguage;
use App\Support\MessageLocalizer;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Throwable;
use Tymon\JWTAuth\Exceptions\JWTException;
use Tymon\JWTAuth\Exceptions\TokenExpiredException;
use Tymon\JWTAuth\Exceptions\TokenInvalidException;

class Handler extends ExceptionHandler
{
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    public function register(): void
    {
        $this->reportable(function (Throwable $e) {
            //
        });
    }

    /**
     * Return JSON for unauthenticated API requests instead of redirecting to route('login').
     */
    protected function unauthenticated($request, AuthenticationException $exception)
    {
        if ($this->isApiRequest($request)) {
            SetLocaleFromAcceptLanguage::apply($request);

            return response()->json([
                'success' => false,
                'message' => MessageLocalizer::localize('Unauthenticated.'),
                'data' => (object) [],
            ], 401);
        }

        return parent::unauthenticated($request, $exception);
    }

    public function render($request, Throwable $e)
    {
        if ($this->isApiRequest($request)) {
            return $this->apiResponse($request, $e);
        }

        return parent::render($request, $e);
    }

    private function isApiRequest($request): bool
    {
        return $request->is('api/*')
            || str_contains($request->path(), 'api/')
            || $request->expectsJson();
    }

    private function apiResponse($request, Throwable $e)
    {
        SetLocaleFromAcceptLanguage::apply($request);

        // ModelNotFound -> 404, AuthorizationException -> 403, etc. instead of a generic 500.
        $e = $this->prepareException($this->mapException($e));

        if ($e instanceof TokenExpiredException) {
            return response()->json([
                'success' => false,
                'message' => MessageLocalizer::localize('Token expired.'),
                'data' => (object) [],
            ], 401);
        }

        if ($e instanceof TokenInvalidException) {
            return response()->json([
                'success' => false,
                'message' => MessageLocalizer::localize('Token invalid.'),
                'data' => (object) [],
            ], 401);
        }

        if ($e instanceof JWTException) {
            if ($this->isAuthAttemptRequest($request) && ! filled(config('jwt.secret'))) {
                return response()->json([
                    'success' => false,
                    'message' => MessageLocalizer::localize(
                        'Sign-in is not configured on the server yet. Set JWT_SECRET in laravel/.env (run php artisan jwt:secret).'
                    ),
                    'data' => (object) [],
                ], 503);
            }

            return response()->json([
                'success' => false,
                'message' => MessageLocalizer::localize('Authorization token not found or invalid.'),
                'data' => (object) [],
            ], 401);
        }

        if ($e instanceof AuthenticationException) {
            return response()->json([
                'success' => false,
                'message' => MessageLocalizer::localize('Unauthenticated.'),
                'data' => (object) [],
            ], 401);
        }

        if ($e instanceof ValidationException) {
            $firstError = collect($e->errors())->flatten()->first();

            return response()->json([
                'success' => false,
                'message' => $firstError ? MessageLocalizer::localize($firstError) : MessageLocalizer::localize('Validation failed.'),
                'data' => [
                    'errors' => $e->errors(),
                ],
            ], 422);
        }

        if ($e instanceof QueryException && ! config('app.debug')) {
            $sqlState = $e->errorInfo[0] ?? '';
            $sqlMessage = $e->errorInfo[2] ?? $e->getMessage();
            $missingTable = $sqlState === '42S02'
                || str_contains($sqlMessage, "doesn't exist");

            if ($missingTable) {
                return response()->json([
                    'success' => false,
                    'message' => MessageLocalizer::localize(
                        'Database tables are missing or incomplete. In phpMyAdmin, import laravel/database/create_tables.sql then mongodb_data.sql into the database named in laravel/.env.'
                    ),
                    'data' => (object) [],
                ], 503);
            }

            $dbUnreachable = in_array($sqlState, ['HY000', '08001', '1045', '1049', '2002'], true)
                || str_contains($sqlMessage, 'Access denied')
                || str_contains($sqlMessage, 'Unknown database')
                || str_contains($sqlMessage, 'Connection refused');

            if ($dbUnreachable && $this->isAuthAttemptRequest($request)) {
                return response()->json([
                    'success' => false,
                    'message' => MessageLocalizer::localize(
                        'Cannot connect to MySQL. In cPanel, set DB_HOST, DB_DATABASE, DB_USERNAME, and DB_PASSWORD in laravel/.env to match your MySQL user and database.'
                    ),
                    'data' => (object) [],
                ], 503);
            }
        }

        if ($e instanceof HttpException) {
            $msg = $e->getMessage() ?: 'An error occurred.';
            if ($e->getStatusCode() >= 500 && ! config('app.debug')) {
                $msg = 'Server error.';
            }

            return response()->json([
                'success' => false,
                'message' => MessageLocalizer::localize($msg),
                'data' => (object) [],
            ], $e->getStatusCode());
        }

        $message = config('app.debug') ? $e->getMessage() : 'Server error.';
        $code = method_exists($e, 'getStatusCode') ? (int) $e->getStatusCode() : 500;
        if ($code < 400 || $code > 599) {
            $code = 500;
        }

        $data = (object) [];
        $diagToken = (string) config('app.diagnostic_token');
        $diagHeader = (string) $request->header('X-Diagnostic');
        if ($code >= 500 && $diagToken !== '' && hash_equals($diagToken, $diagHeader)) {
            $data = [
                'exception' => $e::class,
                'detail' => $e->getMessage(),
                'at' => $e->getFile().':'.$e->getLine(),
            ];
        }

        return response()->json([
            'success' => false,
            'message' => MessageLocalizer::localize($message),
            'data' => $data,
        ], $code);
    }

    private function isAuthAttemptRequest($request): bool
    {
        $path = trim($request->path(), '/');

        return (bool) preg_match('#^api/v1/(customers/(login|register)|employees/login)$#', $path);
    }
}
