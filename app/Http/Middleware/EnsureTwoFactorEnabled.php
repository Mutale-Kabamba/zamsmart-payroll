<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Super Admin and employer Admin / HR must turn on two-factor sign-in before using the app.
 * Until they do, every page sends them to the setup screen (sign-out, first-password and
 * email-confirmation steps still work).
 */
class EnsureTwoFactorEnabled
{
    private const ALLOWED = ['two-factor.*', 'logout', 'password.change', 'password.change.update', 'verification.*', 'profile.avatar'];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->requiresTwoFactor() && ! $user->hasTwoFactor() && ! $request->routeIs(...self::ALLOWED)) {
            return $request->expectsJson()
                ? response()->json(['message' => 'Turn on two-factor sign-in first.'], 403)
                : redirect()->route('two-factor.show');
        }

        return $next($request);
    }
}
