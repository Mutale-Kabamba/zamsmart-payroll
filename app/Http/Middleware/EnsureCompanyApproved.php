<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Guards all employer features (HR admin area and employee portal):
 * - the super admin is sent back to the platform console (never sees employer data);
 * - users of a pending, rejected or suspended employer see their account status page.
 */
class EnsureCompanyApproved
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user?->isSuperAdmin()) {
            return $request->expectsJson()
                ? abort(403, 'The ZamSmart Super Admin cannot access employer data.')
                : redirect()->route('platform.employers.index');
        }

        if (! $user?->company?->isApproved()) {
            return $request->expectsJson()
                ? abort(403, 'This employer account is not active.')
                : redirect()->route('account.status');
        }

        return $next($request);
    }
}
