<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Users signed in with a generated temporary password must choose their own before doing anything else. */
class EnsurePasswordChanged
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->must_change_password) {
            return $request->expectsJson()
                ? abort(403, 'Please choose a new password first.')
                : redirect()->route('password.change');
        }

        return $next($request);
    }
}
