<?php

namespace App\Http\Middleware;

use App\Support\FrontendAssets;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    /** Paths that contain private, auth, or tenant data and must never be indexed. */
    private const NOINDEX_PATTERNS = [
        'login',
        'register',
        'password/*',
        'set-password/*',
        'email/*',
        'account/*',
        'profile',
        'profile/*',
        'platform',
        'platform/*',
        'dashboard',
        'portal',
        'portal/*',
        'employees',
        'employees/*',
        'documents',
        'documents/*',
        'payroll',
        'payroll/*',
        'payroll-items/*',
        'anomalies/*',
        'leave',
        'leave/*',
        'settings',
        'settings/*',
        'payslips/*',
        'assistant',
        'assistant/*',
        'approvals',
        'approvals/*',
        'loans',
        'loans/*',
        'contractors',
        'contractors/*',
        'compliance',
        'compliance/*',
        'bank-changes',
        'bank-changes/*',
        'companies',
        'companies/*',
        'employees-onboarding',
        'employees-onboarding/*',
        'employees-exit-settlement',
        'employees-exit-settlement/*',
        'onboard/*',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $headers = $response->headers;
        $headers->set('X-Content-Type-Options', 'nosniff', false);
        $headers->set('X-Frame-Options', 'SAMEORIGIN', false);
        $headers->set('Referrer-Policy', 'strict-origin-when-cross-origin', false);
        $headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(self), payment=(), usb=()', false);
        $headers->set('X-Permitted-Cross-Domain-Policies', 'none', false);

        if ($request->isSecure()) {
            $headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains', false);
        }

        if (! $headers->has('Content-Security-Policy')) {
            // Tailwind's CDN is only allowed while pages are on the CDN fallback (no Vite build).
            // 'unsafe-eval' stays: Alpine's standard build evaluates x-data/x-on expressions.
            // jsdelivr stays for the Quill editor and the Alpine fallback.
            $tailwindCdn = FrontendAssets::built() ? '' : ' https://cdn.tailwindcss.com';
            $hot = FrontendAssets::hot();
            $dev = $hot ? ' '.$hot : '';
            $devSocket = $hot ? ' '.preg_replace('#^http#', 'ws', $hot) : '';

            $headers->set('Content-Security-Policy', implode('; ', [
                "default-src 'self'",
                "script-src 'self' 'unsafe-inline' 'unsafe-eval'{$tailwindCdn}{$dev} https://cdn.jsdelivr.net https://pay.lenco.co https://pay.sandbox.lenco.co",
                "style-src 'self' 'unsafe-inline'{$dev} https://fonts.googleapis.com https://cdn.jsdelivr.net",
                "font-src 'self' data:{$dev} https://fonts.gstatic.com",
                "img-src 'self' data: blob: https:",
                "connect-src 'self'{$dev}{$devSocket} https://*.lenco.co",
                "frame-src 'self' https://*.lenco.co",
                "object-src 'none'",
                "form-action 'self'",
                "base-uri 'self'",
                "frame-ancestors 'self'",
            ]));
        }

        if ($request->is(...self::NOINDEX_PATTERNS)) {
            $headers->set('X-Robots-Tag', 'noindex, nofollow, noarchive');
        }

        return $response;
    }
}
