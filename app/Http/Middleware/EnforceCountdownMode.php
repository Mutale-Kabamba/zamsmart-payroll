<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Locks the entire site to the pre-launch Countdown page until lifted.
 * Set COUNTDOWN_LOCK=false in the environment to restore full site access.
 */
class EnforceCountdownMode
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! config('zamsmart_policy.countdown_lock', true)) {
            return $next($request);
        }

        if ($this->isAllowed($request)) {
            return $next($request);
        }

        if ($request->isMethod('GET') || $request->isMethod('HEAD')) {
            return redirect()->route('home');
        }

        return $request->expectsJson()
            ? response()->json(['message' => 'ZamSmart Payroll is currently in pre-launch countdown mode.'], 403)
            : response('ZamSmart Payroll is currently in pre-launch countdown mode.', 403);
    }

    private function isAllowed(Request $request): bool
    {
        $path = trim($request->path(), '/');

        if ($request->isMethod('POST') && in_array($path, ['countdown/contribute', 'countdown/early-access'], true)) {
            return true;
        }

        if (! ($request->isMethod('GET') || $request->isMethod('HEAD'))) {
            return false;
        }

        if (in_array($path, ['', 'countdown', 'up', 'robots.txt', 'favicon.ico', 'favicon.svg', 'manifest.webmanifest'], true)) {
            return true;
        }

        if (str_starts_with($path, 'storage/') || str_starts_with($path, 'apple-touch-icon')) {
            return true;
        }

        return false;
    }
}
