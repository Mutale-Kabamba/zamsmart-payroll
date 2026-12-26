<?php

namespace Tests\Feature;

use App\Models\CompanyProfile;
use App\Models\Employee;
use App\Models\EmployeeContract;
use App\Models\PayrollItem;
use App\Models\PayrollRun;
use App\Models\StatutoryRuleVersion;
use App\Models\User;
use App\Support\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WageBillTest extends TestCase
{
    use RefreshDatabase;

    private CompanyProfile $company;

    private User $admin;

    private PayrollRun $run;

    protected function setUp(): void
    {
        parent::setUp();

        $this->company = CompanyProfile::create([
            'name' => 'WageBill Co',
            'status' => CompanyProfile::STATUS_APPROVED,
            'tpin' => '1001234567',
            'napsa_employer_no' => 'NAP-100',
            'nhima_employer_no' => 'NHI-200',
        ]);

        Tenant::set($this->company);

        $this->admin = User::factory()->create([
            'company_profile_id' => $this->company->id,
            'role' => User::ROLE_ADMIN,
            'email_verified_at' => now(),
            'must_change_password' => false,
        ]);

        $rules = StatutoryRuleVersion::create([
            'name' => '2026 Rules',
            'effective_from' => '2025-01-01',
            'paye_bands' => [['min' => 0, 'max' => 5100, 'rate' => 0], ['min' => 5100, 'max' => null, 'rate' => 0.2]],
            'napsa_employee_rate' => 0.05,
            'napsa_employer_rate' => 0.05,
            'napsa_insurable_ceiling' => 37236,
            'napsa_max_employee_contribution' => 1861.80,
            'nhima_employee_rate' => 0.01,
            'nhima_employer_rate' => 0.01,
            'sdl_rate' => 0.005,
            'standard_monthly_hours' => 173.33,
            'overtime_normal_multiplier' => 1.5,
            'overtime_holiday_multiplier' => 2.0,
            'annual_leave_days_per_month' => 2.0,
            'minimum_wages' => [],
        ]);

        $emp = Employee::create([
            'company_profile_id' => $this->company->id,
            'staff_no' => 'EMP-001',
            'first_name' => 'Mutale',
            'last_name' => 'Kabamba',
            'nrc_number' => '123456/10/1',
            'tpin' => '1009998887',
            'job_title' => 'Engineer',
            'hire_date' => '2026-01-01',
            'status' => 'active',
        ]);

        EmployeeContract::create([
            'employee_id' => $emp->id,
            'contract_type' => 'permanent',
            'basic_salary' => 10000,
            'start_date' => '2026-01-01',
            'is_active' => true,
        ]);

        $this->run = PayrollRun::create([
            'company_profile_id' => $this->company->id,
            'period' => '2026-12',
            'pay_date' => '2026-12-28',
            'statutory_rule_version_id' => $rules->id,
            'status' => 'draft',
            'created_by' => $this->admin->id,
        ]);

        PayrollItem::create([
            'company_profile_id' => $this->company->id,
            'payroll_run_id' => $this->run->id,
            'employee_id' => $emp->id,
            'basic_salary' => 10000,
            'gross_pay' => 10000,
            'paye' => 980,
            'napsa_employee' => 500,
            'napsa_employer' => 500,
            'nhima_employee' => 100,
            'nhima_employer' => 100,
            'sdl_employer' => 50,
            'wcfcb_employer' => 100,
            'total_deductions' => 1580,
            'net_pay' => 8420,
        ]);
    }

    public function test_payroll_show_renders_action_buttons_at_top_and_bottom(): void
    {
        $response = $this->actingAs($this->admin)
            ->get(route('payroll.show', $this->run))
            ->assertOk();

        $html = $response->getContent();
        $this->assertSame(2, substr_count($html, 'Preview Wage Bill'));
        $this->assertSame(2, substr_count($html, 'Approve &amp; Lock Payroll'));
        $this->assertSame(2, substr_count($html, 'Delete draft'));
        $this->assertSame(2, substr_count($html, 'Email All Payslips'));
    }

    public function test_wage_bill_preview_pdf_excel_and_csv_downloads(): void
    {
        $this->actingAs($this->admin)
            ->get(route('payroll.wage-bill', $this->run))
            ->assertOk()
            ->assertSee('Wage Bill Preview')
            ->assertSee('DRAFT — NOT APPROVED')
            ->assertSee('Mutale Kabamba')
            ->assertSee('8,420.00');

        $this->actingAs($this->admin)
            ->get(route('payroll.wage-bill.pdf', $this->run))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        $this->actingAs($this->admin)
            ->get(route('payroll.wage-bill.export', [$this->run, 'format' => 'xlsx']))
            ->assertOk();

        $this->actingAs($this->admin)
            ->get(route('payroll.wage-bill.export', [$this->run, 'format' => 'csv']))
            ->assertOk()
            ->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
    }
}
