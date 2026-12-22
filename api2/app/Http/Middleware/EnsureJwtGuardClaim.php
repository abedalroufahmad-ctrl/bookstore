<?php

namespace App\Http\Middleware;

use App\Support\MessageLocalizer;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureJwtGuardClaim
{
    /**
     * Reject a bearer token whose guard claim does not match this route guard.
     */
    public function handle(Request $request, Closure $next, string $guard): Response
    {
        try {
            $claim = auth($guard)->payload()->get('guard');
        } catch (\Throwable) {
            $claim = null;
        }

        if (! is_string($claim) || $claim !== $guard) {
            return response()->json([
                'success' => false,
                'message' => MessageLocalizer::localize('Unauthenticated.'),
                'data' => (object) [],
            ], 401);
        }

        return $next($request);
    }
}
