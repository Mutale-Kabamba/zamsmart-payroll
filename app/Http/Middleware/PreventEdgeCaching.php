<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Signed-in pages (dashboards, payslips, portal, downloads) must never be stored by a CDN
 * edge (Cloudflare / Laravel Cloud) or a shared proxy, nor kept in the browser's back/forward history.
 */
class PreventEdgeCaching
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($request->user() || $request->hasSession() && $request->session()->has('login_two_factor')) {
            $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0, private');
            $response->headers->set('Pragma', 'no-cache');
            $response->headers->set('Expires', '0');
        }

        return $response;
    }
}
