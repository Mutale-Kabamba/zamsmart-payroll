<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append(\App\Http\Middleware\SecurityHeaders::class);
        $middleware->validateCsrfTokens(except: ['webhooks/lenco']);

        $middleware->web(
            prepend: [\App\Http\Middleware\EnforceCountdownMode::class],
            append: [\App\Http\Middleware\PreventEdgeCaching::class, \App\Http\Middleware\EnsureTwoFactorEnabled::class],
        );

        // Behind Laravel Cloud / Cloudflare: trust the load balancer so HTTPS, client IPs (rate limits) and HSTS are right.
        // TRUSTED_PROXIES='*' on Laravel Cloud, or a comma-separated list of proxy IPs/CIDRs.
        if ($proxies = env('TRUSTED_PROXIES')) {
            $middleware->trustProxies(at: $proxies === '*' ? '*' : array_map('trim', explode(',', $proxies)));
        }

        $middleware->alias([
            'admin' => \App\Http\Middleware\EnsureAdmin::class,
            'super_admin' => \App\Http\Middleware\EnsureSuperAdmin::class,
            'company.approved' => \App\Http\Middleware\EnsureCompanyApproved::class,
            'email.verified' => \App\Http\Middleware\EnsureEmailVerified::class,
            'password.changed' => \App\Http\Middleware\EnsurePasswordChanged::class,
            'plan.feature' => \App\Http\Middleware\RequirePlanFeature::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
