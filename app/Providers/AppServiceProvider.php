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
     * Employer roles:
     *  - admin (Director / Manager / Founder): everything.
     *  - hr (HR / Accountant): people, documents, leave, loans, imports, preparing payroll and exports.
     * Approving money movements and changing company settings or the team stays with admins.
     */
    private function defineEmployerAbilities(): void
    {
        $staff = fn (User $user) => $user->isEmployerStaff();
        $admin = fn (User $user) => $user->isAdmin();

        foreach (['manage-people', 'prepare-payroll', 'export-payroll'] as $ability) {
            Gate::define($ability, $staff);
        }

        foreach (['approve-payroll', 'approve-bank-changes', 'approve-loans', 'manage-settings', 'manage-team'] as $ability) {
            Gate::define($ability, $admin);
        }

        // Optional module: only when the employer switched attendance on AND their plan allows it (all free until 1 Apr 2027).
        Gate::define('use-attendance', fn (User $user) => ! $user->isSuperAdmin()
            && (bool) $user->company?->attendance_enabled
            && app(PlanGateService::class)->hasFeature($user->company, 'attendance_and_shifts'));
    }
}
