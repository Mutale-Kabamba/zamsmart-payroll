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
}
