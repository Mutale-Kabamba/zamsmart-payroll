<?php

namespace Tests\Feature;

use App\Models\CompanyProfile;
use App\Models\StatutoryRuleVersion;
use App\Models\User;
use App\Support\StatutoryWageSchedule;
use App\Support\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SettingsNavigationTest extends TestCase
{
    use RefreshDatabase;

    private CompanyProfile $company;

    private User $admin;

    private User $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->company = CompanyProfile::create([
            'name' => 'Nav Test Co',
            'status' => CompanyProfile::STATUS_APPROVED,
            'pay_day' => 28,
            'wcfcb_rate' => 0.015,
            'sdl_applicable' => true,
        ]);
        Tenant::set($this->company);

        $this->admin = User::create([
            'name' => 'Employer Admin',
            'email' => 'admin@nav.test',
            'password' => bcrypt('password'),
            'role' => User::ROLE_ADMIN,
            'company_profile_id' => $this->company->id,
        ]);
        $this->admin->forceFill(['email_verified_at' => now()])->save();

        $this->superAdmin = User::create([
            'name' => 'Super Admin',
            'email' => 'super@nav.test',
            'password' => bcrypt('password'),
            'role' => User::ROLE_SUPER_ADMIN,
        ]);
        $this->superAdmin->forceFill(['email_verified_at' => now()])->save();

        StatutoryRuleVersion::firstOrCreate(
            ['name' => 'Zambia Statutory 2025/2026'],
            [
                'effective_from' => '2025-01-01',
                'is_active' => true,
                'paye_bands' => [['min' => 0, 'max' => 5100, 'rate' => 0]],
                'napsa_employee_rate' => 0.05,
                'napsa_employer_rate' => 0.05,
                'napsa_insurable_ceiling' => 37236,
                'napsa_max_employee_contribution' => 1861.80,
                'nhima_employee_rate' => 0.01,
                'nhima_employer_rate' => 0.01,
                'sdl_rate' => 0.005,
                'standard_monthly_hours' => 208,
                'shop_standard_monthly_hours' => 195,
                'overtime_normal_multiplier' => 1.5,
                'overtime_holiday_multiplier' => 2.0,
                'night_shift_multiplier' => 0.15,
                'minimum_wages' => ['general' => 1487],
                'minimum_wage_schedules' => StatutoryWageSchedule::defaults(),
            ]
        );
    }

    public function test_all_employer_settings_sub_pages_render_cleanly(): void
    {
        $this->actingAs($this->admin);

        foreach ([
            route('settings.index'),
            route('settings.company'),
            route('settings.statutory'),
            route('settings.components.index'),
            route('settings.document-requirements.index'),
        ] as $url) {
            $this->get($url)->assertOk();
        }

        // Employers must never access platform-level Email Delivery configuration
        $this->get('/settings/email')->assertNotFound();
        $this->get(route('platform.email.index'))->assertForbidden();
    }

    public function test_super_admin_email_delivery_and_statutory_rules_render_cleanly(): void
    {
        $this->actingAs($this->superAdmin)
            ->get(route('platform.email.index'))
            ->assertOk()
            ->assertSee('Mail Server Status', false);

        $this->actingAs($this->superAdmin)
            ->get(route('platform.statutory-rules.index'))
            ->assertOk()
            ->assertSee('Tax &amp; Levies', false)
            ->assertSee('Minimum Wage Schedules', false)
            ->assertSee('Hours, Night Shift', false);
    }
}
