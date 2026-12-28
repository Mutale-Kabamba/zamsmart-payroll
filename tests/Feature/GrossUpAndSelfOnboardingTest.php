<?php

namespace Tests\Feature;

use App\Models\CompanyProfile;
use App\Models\Employee;
use App\Models\EmployeeOnboardingInvite;
use App\Models\StatutoryRuleVersion;
use App\Models\User;
use App\Support\Tenant;
use Database\Seeders\ZambiaBankSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GrossUpAndSelfOnboardingTest extends TestCase
{
    use RefreshDatabase;

    private CompanyProfile $company;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ZambiaBankSeeder::class);

        $this->company = CompanyProfile::create([
            'name' => 'Killer Features Ltd',
            'status' => CompanyProfile::STATUS_APPROVED,
            'pay_day' => 28,
            'wcfcb_rate' => 0.015,
            'sdl_applicable' => true,
        ]);
        Tenant::set($this->company);

        $this->admin = User::create([
            'name' => 'HR Admin',
            'email' => 'hr@killer.zm',
            'password' => bcrypt('password'),
            'role' => User::ROLE_ADMIN,
            'company_profile_id' => $this->company->id,
        ]);
        $this->admin->forceFill(['email_verified_at' => now()])->save();

        StatutoryRuleVersion::create([
            'name' => 'Zambia 2026',
            'effective_from' => '2026-01-01',
            'paye_bands' => [
                ['up_to' => 5100, 'rate' => 0.0],
                ['up_to' => 7100, 'rate' => 0.20],
                ['up_to' => 9200, 'rate' => 0.30],
                ['up_to' => null, 'rate' => 0.37],
            ],
            'napsa_base' => 'gross',
            'napsa_employee_rate' => 0.05,
            'napsa_employer_rate' => 0.05,
            'napsa_insurable_ceiling' => 34164,
            'napsa_max_employee_contribution' => 1708.20,
            'nhima_base' => 'basic',
            'nhima_employee_rate' => 0.01,
            'nhima_employer_rate' => 0.01,
            'sdl_rate' => 0.005,
            'overtime_normal_multiplier' => 1.5,
            'overtime_holiday_multiplier' => 2.0,
        ]);
    }

    public function test_gross_up_calculator_hits_exact_target_net_pay(): void
    {
        $this->actingAs($this->admin)
            ->get(route('payroll.gross-up.index'))
            ->assertOk()
            ->assertSee('Gross-Up Salary Calculator', false);

        $res = $this->actingAs($this->admin)
            ->postJson(route('payroll.gross-up.calculate'), [
                'target_net' => 15000,
                'taxable_allowances' => 0,
                'non_taxable_allowances' => 0,
                'napsa_exempt' => false,
            ])
            ->assertOk()
            ->json();

        $this->assertEqualsWithDelta(15000.0, $res['net_pay'], 0.05);
        $this->assertGreaterThan(15000.0, $res['basic_salary']);
        $this->assertGreaterThan($res['gross_pay'], $res['total_cost_to_company']);

        // NAPSA exempt lowers required gross
        $exempt = $this->actingAs($this->admin)
            ->postJson(route('payroll.gross-up.calculate'), [
                'target_net' => 15000,
                'napsa_exempt' => true,
            ])
            ->assertOk()
            ->json();

        $this->assertSame(0.0, (float) $exempt['napsa_employee']);
        $this->assertLessThan($res['basic_salary'], $exempt['basic_salary']);
    }

    public function test_employee_self_onboarding_end_to_end_link_submit_and_activate(): void
    {
        // HR creates invite link
        $this->actingAs($this->admin)
            ->post(route('employees.self-onboarding.store'), [
                'first_name' => 'Thandiwe',
                'last_name' => 'Banda',
                'job_title' => 'Accountant',
                'department' => 'Finance',
                'basic_salary' => 12000,
            ])
            ->assertRedirect();

        $invite = EmployeeOnboardingInvite::firstOrFail();
        $this->assertSame('pending', $invite->status);

        // New hire opens public link (signed out)
        auth()->logout();
        $this->get(route('onboard.show', $invite->token))
            ->assertOk()
            ->assertSee('Employee Self-Onboarding Form', false);

        // New hire submits with messy NRC & new 057 Airtel phone -> auto-normalized!
        $this->post(route('onboard.submit', $invite->token), [
            'first_name' => 'Thandiwe',
            'last_name' => 'Banda',
            'nrc_number' => '234567101',
            'tpin' => '1002345678',
            'whatsapp_phone' => '0571234567',
            'email' => 'thandiwe@killer.zm',
            'payment_method' => 'mobile_money',
            'bank_name' => 'Airtel Money',
            'bank_account_no' => '0571234567',
        ])->assertSessionHas('submitted', true);

        $invite->refresh();
        $this->assertSame('submitted', $invite->status);
        $this->assertSame('234567/10/1', $invite->payload['nrc_number']);
        $this->assertSame('+260571234567', $invite->payload['whatsapp_phone']);

        // HR clicks Verify & Activate -> creates Employee + Active Contract!
        $this->actingAs($this->admin)
            ->post(route('employees.self-onboarding.activate', $invite))
            ->assertRedirect();

        $invite->refresh();
        $this->assertSame('activated', $invite->status);
        $emp = Employee::findOrFail($invite->employee_id);
        $this->assertSame('234567/10/1', $emp->nrc_number);
        $this->assertSame(12000.0, (float) $emp->activeContract->basic_salary);
    }
}
