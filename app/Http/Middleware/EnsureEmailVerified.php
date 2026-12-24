<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sends signed-in users who haven't confirmed their email address to the
 * "check your inbox" page. Does nothing when verification is switched off
 * (AUTH_EMAIL_VERIFICATION=false).
 */
class EnsureEmailVerified
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->needsEmailVerification()) {
            return $request->expectsJson()
                ? abort(403, 'Please confirm your email address first.')
                : redirect()->route('verification.notice');
        }

        return $next($request);
    }
}
