<?php

namespace Tests\Feature;

use App\Models\CompanyProfile;
use App\Models\Employee;
use App\Models\EmployeeContract;
use App\Models\EmployeeLoan;
use App\Models\User;
use App\Support\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExitSettlementTest extends TestCase
{
    use RefreshDatabase;

    private CompanyProfile $company;

    private User $admin;

    private Employee $employee;

    protected function setUp(): void
    {
        parent::setUp();

        $this->company = CompanyProfile::create([
            'name' => 'Copperbelt Engineering Ltd',
            'status' => CompanyProfile::STATUS_APPROVED,
            'pay_day' => 28,
            'wcfcb_rate' => 0.015,
            'sdl_applicable' => true,
        ]);
        Tenant::set($this->company);

        $this->admin = User::create([
            'name' => 'HR Admin',
            'email' => 'hr@copperbelt.zm',
            'password' => bcrypt('password'),
            'role' => User::ROLE_ADMIN,
            'company_profile_id' => $this->company->id,
        ]);
        $this->admin->forceFill(['email_verified_at' => now()])->save();

        $this->employee = Employee::create([
            'company_profile_id' => $this->company->id,
            'staff_no' => 'EMP-001',
            'first_name' => 'Chanda',
            'last_name' => 'Mwila',
            'nrc_number' => '123456/10/1',
            'job_title' => 'Site Engineer',
            'department' => 'Operations',
            'hire_date' => '2024-01-01',
            'status' => 'active',
            'annual_leave_balance' => 11.0,
        ]);

        EmployeeContract::create([
            'employee_id' => $this->employee->id,
            'contract_type' => 'fixed_term',
            'basic_salary' => 22000.00,
            'gratuity_rate' => 25.0,
            'start_date' => '2024-01-01',
            'is_active' => true,
        ]);

        EmployeeLoan::create([
            'company_profile_id' => $this->company->id,
            'employee_id' => $this->employee->id,
            'type' => 'staff_loan',
            'principal' => 5000.00,
            'instalment' => 1000.00,
            'balance' => 2500.00,
            'start_period' => '2025-06',
            'status' => 'active',
            'consent_signed' => true,
        ]);
    }

    public function test_exit_settlement_page_loads(): void
    {
        $this->actingAs($this->admin)
            ->get(route('employees.exit-settlement.index'))
            ->assertOk()
            ->assertSee('Chanda Mwila', false);
    }

    public function test_calculate_computes_gratuity_leave_severance_and_loan_deduction(): void
    {
        $res = $this->actingAs($this->admin)
            ->postJson(route('employees.exit-settlement.calculate'), [
                'employee_id' => $this->employee->id,
                'exit_date' => '2026-01-01',
                'reason' => 'redundancy',
                'working_days_served' => 10,
                'notice_days' => 22,
                'include_gratuity' => true,
                'include_severance' => true,
            ])
            ->assertOk()
            ->json();

        // Daily rate = 22,000 / 22 = 1,000
        $this->assertEquals(1000.00, $res['daily_rate']);
        $this->assertEquals(24, $res['months_served']);
        $this->assertEquals(2, $res['completed_years']);

        // Pro-rata: 10 * 1,000 = 10,000
        $this->assertEquals(10000.00, $res['pro_rata_salary']);
        // Leave: 11 * 1,000 = 11,000
        $this->assertEquals(11000.00, $res['leave_payout']);
        // Notice: 22 * 1,000 = 22,000
        $this->assertEquals(22000.00, $res['notice_pay']);
        // Gratuity: (22,000 * 24) * 0.25 = 132,000
        $this->assertEquals(132000.00, $res['gratuity']);
        // Redundancy severance: 2 completed years * (22,000 * 2) = 88,000
        $this->assertEquals(88000.00, $res['severance']);
        // Active loan balance deducted
        $this->assertEquals(2500.00, $res['loan_balance']);

        $expectedTotal = 10000 + 11000 + 22000 + 132000 + 88000;
        $this->assertEquals($expectedTotal, $res['total_earnings']);
        $this->assertEquals($expectedTotal - 2500, $res['net_settlement']);

        // When contract gratuity_rate is 0, checking include_gratuity still defaults to 25%
        $this->employee->activeContract->update(['gratuity_rate' => 0]);
        $fallback = $this->actingAs($this->admin)
            ->postJson(route('employees.exit-settlement.calculate'), [
                'employee_id' => $this->employee->id,
                'exit_date' => '2026-01-01',
                'reason' => 'resignation',
                'include_gratuity' => true,
            ])
            ->assertOk()
            ->json();
        $this->assertEquals(25.0, $fallback['gratuity_rate_pct']);
        $this->assertEquals(132000.00, $fallback['gratuity']);
    }

    public function test_pdf_endpoint_downloads_certificate_of_service_pdf(): void
    {
        $response = $this->actingAs($this->admin)
            ->post(route('employees.exit-settlement.pdf'), [
                'employee_id' => $this->employee->id,
                'exit_date' => '2026-01-01',
                'reason' => 'end_of_contract',
                'working_days_served' => 10,
                'notice_days' => 0,
                'include_gratuity' => 1,
                'include_severance' => 0,
            ]);

        $response->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $response->headers->get('Content-Type'));
        $this->assertStringContainsString('Final_Settlement_Chanda_Mwila_2026-01-01.pdf', (string) $response->headers->get('Content-Disposition'));
    }
}
