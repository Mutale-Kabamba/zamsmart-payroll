<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Employer back office: admins and HR / Accountants. Admin-only actions are guarded by gates (can:...). */
class EnsureAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user() || ! $request->user()->isEmployerStaff()) {
            abort(403, 'Employer staff access required.');
        }

        return $next($request);
    }
}
