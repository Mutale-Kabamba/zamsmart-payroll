<?php

namespace Tests\Feature;

use App\Models\CompanyProfile;
use App\Models\User;
use App\Support\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OnboardingChecklistTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_employer_sees_getting_started_checklist_and_soft_payroll_guard(): void
    {
        $company = CompanyProfile::create([
            'name' => 'Fresh Start Ltd',
            'status' => CompanyProfile::STATUS_APPROVED,
            'pay_day' => 28,
            'wcfcb_rate' => 0.015,
            'sdl_applicable' => true,
        ]);
        Tenant::set($company);

        $admin = User::create([
            'name' => 'Founder',
            'email' => 'founder@fresh.zm',
            'password' => bcrypt('password'),
            'role' => User::ROLE_ADMIN,
            'company_profile_id' => $company->id,
        ]);
        $admin->forceFill(['email_verified_at' => now()])->save();

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Getting Started', false)
            ->assertSee('0 of 6 done', false)
            ->assertSee('Add staff before running payroll.', false)
            ->assertSee('Bulk Import', false);
    }

    private function freshAdmin(array $company = []): array
    {
        $company = CompanyProfile::create(array_merge([
            'name' => 'Fresh Start Ltd',
            'status' => CompanyProfile::STATUS_APPROVED,
            'wcfcb_rate' => 0.015,
            'sdl_applicable' => true,
        ], $company));
        Tenant::set($company);

        $admin = User::create([
            'name' => 'Founder',
            'email' => 'founder'.$company->id.'@fresh.zm',
            'password' => bcrypt('password'),
            'role' => User::ROLE_ADMIN,
            'company_profile_id' => $company->id,
        ]);
        $admin->forceFill(['email_verified_at' => now()])->save();

        return [$company, $admin];
    }

    public function test_checklist_spotlights_the_next_step_with_a_clear_action(): void
    {
        [, $admin] = $this->freshAdmin();

        $this->actingAs($admin)->get(route('dashboard'))
            ->assertOk()
            ->assertSeeInOrder(['Next step', '1 of 6', 'Add your pay day and company bank account', 'Open company settings'], false)
            ->assertSee('3 steps needed before your first payroll', false)
            ->assertSee('About 18 minutes left', false)
            ->assertSee('Optional', false)
            ->assertDontSee('_dismissed', false);
    }

    public function test_next_step_moves_on_once_company_settings_are_done(): void
    {
        [, $admin] = $this->freshAdmin(['pay_day' => 28, 'bank_account_no' => '0123456789']);

        $this->actingAs($admin)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('1 of 6 done', false)
            ->assertSeeInOrder(['Next step', '2 of 6', 'Choose what you record about each employee'], false)
            ->assertSee('Review', false);
    }
}
