<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->defineEmployerAbilities();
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

        // Optional module: only when the employer switched attendance on.
        Gate::define('use-attendance', fn (User $user) => ! $user->isSuperAdmin() && (bool) $user->company?->attendance_enabled);
    }
}
