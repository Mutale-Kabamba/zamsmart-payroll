<?php

namespace App\Http\Middleware;

use App\Services\PlanGateService;
use App\Support\Tenant;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Blocks access to routes whose plan feature is locked AFTER the free launch period / trial.
 * Redirects web users to Billing with a clear upgrade prompt instead of a harsh 403/500.
 */
class RequirePlanFeature
{
    public function __construct(private readonly PlanGateService $plans) {}

    public function handle(Request $request, Closure $next, string $feature): Response
    {
        $company = Tenant::company();
        if (! $company || $this->plans->hasFeature($company, $feature)) {
            return $next($request);
        }

        $meta = config("plans.feature_labels.{$feature}", ['title' => 'This feature', 'min_plan' => 'a higher plan']);
        $message = "{$meta['title']} requires the {$meta['min_plan']} plan. Upgrade on your Billing page to unlock it — your existing data is safe.";

        if ($request->expectsJson()) {
            return response()->json(['message' => $message, 'upgrade_url' => route('settings.billing.index')], 402);
        }

        return redirect()->route('settings.billing.index')->with('upgrade_prompt', $message);
    }
}
