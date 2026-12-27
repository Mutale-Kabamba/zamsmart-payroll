<?php

namespace App\Providers;

use App\Models\User;
use App\Services\Payroll\DraftRunSync;
use App\Services\PlanGateService;
use App\Support\Tenant;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // One per request, so several changes to the same person refresh their draft payslips once.
        $this->app->scoped(DraftRunSync::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->defineEmployerAbilities();

        // Starting a payment sends a USSD prompt to someone's phone: 3 a minute per user at most.
        \Illuminate\Support\Facades\RateLimiter::for('payment-init', fn (\Illuminate\Http\Request $request) => [
            \Illuminate\Cache\RateLimiting\Limit::perMinute(3)->by('pay:'.($request->user()?->id ?: $request->ip())),
        ]);

        // Production always generates https:// links (behind Laravel Cloud's load balancer).
        if ($this->app->isProduction()) {
            \Illuminate\Support\Facades\URL::forceHttps();
        }

        // Draft payroll runs follow changes to employees, contracts, leave, loans and benefits.
        DraftRunSync::listen();

        Blade::if('planFeature', function (string $feature): bool {
            $company = Tenant::company();

            return ! $company || app(PlanGateService::class)->hasFeature($company, $feature);
        });
    }

    /**
     * Employer abilities backed by built-in roles + customizable OrgRole permissions.
     * Existing `admin` and `hr` users keep 100% of their previous access.
     */
    private function defineEmployerAbilities(): void
    {
        // Granular permission keys (e.g. employees.view, payroll.approve, audit.view…)
        foreach (\App\Models\OrgRole::allPermissionKeys() as $permission) {
            Gate::define($permission, fn (User $user) => $user->hasOrgPermission($permission));
        }

        // Legacy ability names mapped cleanly to granular permissions
        Gate::define('manage-people', fn (User $user) => $user->hasOrgPermission('employees.manage') || $user->hasOrgPermission('employees.view'));
        Gate::define('prepare-payroll', fn (User $user) => $user->hasOrgPermission('payroll.prepare'));
        Gate::define('export-payroll', fn (User $user) => $user->hasOrgPermission('payroll.export'));
        Gate::define('approve-payroll', fn (User $user) => $user->hasOrgPermission('payroll.approve'));
        Gate::define('approve-bank-changes', fn (User $user) => $user->hasOrgPermission('bank_changes.approve'));
        Gate::define('approve-loans', fn (User $user) => $user->hasOrgPermission('loans.approve'));
        Gate::define('manage-settings', fn (User $user) => $user->hasOrgPermission('settings.manage'));
        Gate::define('manage-team', fn (User $user) => $user->hasOrgPermission('team.manage'));

        // Optional module: only when the employer switched attendance on AND their plan allows it (all free until 1 Apr 2027).
        Gate::define('use-attendance', fn (User $user) => ! $user->isSuperAdmin()
            && (bool) $user->company?->attendance_enabled
            && app(PlanGateService::class)->hasFeature($user->company, 'attendance_and_shifts'));
    }
}
