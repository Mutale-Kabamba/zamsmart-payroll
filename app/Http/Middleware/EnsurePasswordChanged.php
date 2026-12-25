<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Users signed in with a generated temporary password must choose their own before doing anything else.
 * Also signs out team members whose access was removed while they were signed in.
 */
class EnsurePasswordChanged
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->deactivated_at) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors(['email' => 'Your access to ZamSmart has been removed. Contact your employer if this is a mistake.']);
        }

        if ($request->user()?->must_change_password) {
            return $request->expectsJson()
                ? abort(403, 'Please choose a new password first.')
                : redirect()->route('password.change');
        }

        return $next($request);
    }
}
