<?php

namespace Tests\Feature;

use App\Models\CompanyProfile;
use App\Models\Employee;
use App\Models\EmployeeContract;
use App\Models\EmployeeLoan;
use App\Models\PayrollRun;
use App\Models\StatutoryRuleVersion;
use App\Models\User;
use App\Support\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SmartAssistantTest extends TestCase
{
    use RefreshDatabase;

    private CompanyProfile $company;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->company = CompanyProfile::create([
            'name' => 'ZamSmart Magic Ltd',
            'status' => CompanyProfile::STATUS_APPROVED,
            'pay_day' => 28,
            'wcfcb_rate' => 0.015,
            'sdl_applicable' => true,
        ]);
        Tenant::set($this->company);

        $this->admin = User::create([
            'name' => 'HR Admin',
            'email' => 'hr@magic.zm',
            'password' => bcrypt('password'),
            'role' => User::ROLE_ADMIN,
            'company_profile_id' => $this->company->id,
        ]);
        $this->admin->forceFill(['email_verified_at' => now()])->save();

        $rules = StatutoryRuleVersion::create([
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

        $employee = Employee::create([
            'company_profile_id' => $this->company->id,
            'staff_no' => 'EMP-101',
            'first_name' => 'Bwalya',
            'last_name' => 'Kunda',
            'nrc_number' => '111222/10/1',
            'tpin' => null, // intentionally missing for health check / missing report
            'napsa_ssn' => '99887766',
            'job_title' => 'Accountant',
            'department' => 'Finance',
            'payment_method' => 'bank',
            'bank_name' => 'Zanaco',
            'bank_account_no' => '0123456789',
            'hire_date' => '2025-01-01',
            'status' => 'active',
            'annual_leave_balance' => 12.0,
        ]);

        EmployeeContract::create([
            'employee_id' => $employee->id,
            'contract_type' => 'permanent',
            'basic_salary' => 18000.00,
            'start_date' => '2025-01-01',
            'is_active' => true,
        ]);

        EmployeeLoan::create([
            'company_profile_id' => $this->company->id,
            'employee_id' => $employee->id,
            'type' => 'staff_loan',
            'principal' => 6000.00,
            'instalment' => 1000.00,
            'balance' => 4000.00,
            'start_period' => '2026-01',
            'status' => 'active',
            'consent_signed' => true,
        ]);

        PayrollRun::create([
            'company_profile_id' => $this->company->id,
            'period' => '2026-11',
            'pay_date' => '2026-11-28',
            'statutory_rule_version_id' => $rules->id,
            'status' => 'paid',
            'sequence' => 0,
            'total_gross' => 18000.00,
            'total_paye' => 4086.00,
            'total_napsa_employee' => 900.00,
            'total_napsa_employer' => 900.00,
            'total_nhima_employee' => 180.00,
            'total_nhima_employer' => 180.00,
            'total_sdl' => 90.00,
            'total_wcfcb' => 270.00,
            'total_deductions' => 5166.00,
            'total_net' => 12834.00,
            'total_employer_cost' => 19440.00,
        ]);
    }

    public function test_assistant_page_loads_with_health_score(): void
    {
        $this->actingAs($this->admin)
            ->get(route('assistant.index'))
            ->assertOk()
            ->assertSee('Ask ZamSmart', false)
            ->assertSee('Pre-Flight Payroll Health', false)
            ->assertSee('Statutory IDs (NRC / TPIN / SSN)', false);
    }

    public function test_assistant_answers_natural_language_questions(): void
    {
        // Statutory question
        $stat = $this->actingAs($this->admin)
            ->postJson(route('assistant.ask'), ['question' => 'How much PAYE and NAPSA do we owe?'])
            ->assertOk()
            ->json();
        $this->assertStringContainsString('Statutory Liabilities', $stat['title']);
        $this->assertStringContainsString('2026-11', $stat['title']);

        // Missing data question
        $missing = $this->actingAs($this->admin)
            ->postJson(route('assistant.ask'), ['question' => 'Which employees have missing TPIN?'])
            ->assertOk()
            ->json();
        $this->assertStringContainsString('1 employee has missing details', $missing['title']);
        $this->assertSame('Bwalya Kunda', $missing['rows'][0][0]);
        $this->assertStringContainsString('TPIN', $missing['rows'][0][2]);

        // Loan question
        $loans = $this->actingAs($this->admin)
            ->postJson(route('assistant.ask'), ['question' => 'Who has active loans?'])
            ->assertOk()
            ->json();
        $this->assertStringContainsString('4,000.00', $loans['summary']);

        // Employee name lookup
        $emp = $this->actingAs($this->admin)
            ->postJson(route('assistant.ask'), ['question' => 'What is Bwalya Kunda salary?'])
            ->assertOk()
            ->json();
        $this->assertStringContainsString('Bwalya Kunda', $emp['title']);
        $this->assertStringContainsString('18,000.00', $emp['summary']);
    }
}
