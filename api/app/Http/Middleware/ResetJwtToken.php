<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ResetJwtToken
{
    /**
     * Drop any JWT cached on the guard so this request is authenticated
     * from its own Authorization header.
     */
    public function handle(Request $request, Closure $next): Response
    {
        foreach (['customer', 'employee'] as $guard) {
            try {
                auth($guard)->unsetToken();
            } catch (\Throwable) {
                // Guard may not have a token yet.
            }
        }

        auth()->forgetGuards();

        return $next($request);
    }
}
