<?php

namespace Tests\Feature;

use App\Models\CompanyProfile;
use App\Models\Employee;
use App\Models\PayrollItem;
use App\Models\PayrollRun;
use App\Models\StatutoryRuleVersion;
use App\Models\User;
use App\Support\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmployeeManageActionsTest extends TestCase
{
    use RefreshDatabase;

    private CompanyProfile $company;

    private User $admin;

    private User $hr;

    protected function setUp(): void
    {
        parent::setUp();

        $this->company = CompanyProfile::create([
            'name' => 'AdminCo Zambia',
            'status' => CompanyProfile::STATUS_APPROVED,
        ]);

        Tenant::set($this->company);

        $this->admin = User::factory()->create([
            'company_profile_id' => $this->company->id,
            'role' => User::ROLE_ADMIN,
            'email_verified_at' => now(),
            'must_change_password' => false,
        ]);

        $this->hr = User::factory()->create([
            'company_profile_id' => $this->company->id,
            'role' => 'hr',
            'email_verified_at' => now(),
            'must_change_password' => false,
        ]);
    }

    private function makeEmployee(string $staffNo, string $first): Employee
    {
        return Employee::create([
            'company_profile_id' => $this->company->id,
            'staff_no' => $staffNo,
            'first_name' => $first,
            'last_name' => 'Banda',
            'job_title' => 'Clerk',
            'hire_date' => '2026-01-01',
            'status' => 'active',
        ]);
    }

    public function test_admin_can_archive_restore_and_delete_employee_while_hr_is_forbidden(): void
    {
        $emp = $this->makeEmployee('EMP-001', 'Chileshe');

        // HR cannot archive, delete, or clear all
        $this->actingAs($this->hr)->patch(route('employees.archive', $emp))->assertForbidden();
        $this->actingAs($this->hr)->delete(route('employees.destroy', $emp))->assertForbidden();
        $this->actingAs($this->hr)->delete(route('employees.clear-all'), ['confirm_clear' => 'CLEAR'])->assertForbidden();

        // Admin archives & restores
        $this->actingAs($this->admin)->patch(route('employees.archive', $emp))->assertRedirect();
        $this->assertSame('inactive', $emp->fresh()->status);

        $this->actingAs($this->admin)->patch(route('employees.archive', $emp))->assertRedirect();
        $this->assertSame('active', $emp->fresh()->status);

        // Admin deletes employee without locked payroll history
        $this->actingAs($this->admin)->delete(route('employees.destroy', $emp))->assertRedirect();
        $this->assertNull(Employee::find($emp->id));
    }

    public function test_clear_all_deletes_unpaid_employees_and_archives_those_with_approved_payroll(): void
    {
        $freeEmp = $this->makeEmployee('EMP-001', 'Alice');
        $paidEmp = $this->makeEmployee('EMP-002', 'Bob');

        $rules = StatutoryRuleVersion::create([
            'name' => 'Rules',
            'effective_from' => '2025-01-01',
            'paye_bands' => [['min' => 0, 'max' => null, 'rate' => 0]],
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

        $run = PayrollRun::create([
            'company_profile_id' => $this->company->id,
            'period' => '2026-12',
            'pay_date' => '2026-12-28',
            'statutory_rule_version_id' => $rules->id,
            'status' => 'approved',
        ]);

        PayrollItem::create([
            'company_profile_id' => $this->company->id,
            'payroll_run_id' => $run->id,
            'employee_id' => $paidEmp->id,
            'basic_salary' => 5000,
            'gross_pay' => 5000,
            'net_pay' => 4700,
        ]);

        // Individual delete on paid employee is blocked
        $this->actingAs($this->admin)
            ->delete(route('employees.destroy', $paidEmp))
            ->assertSessionHasErrors('employees');

        // Clear all deletes freeEmp and safely archives paidEmp
        $this->actingAs($this->admin)
            ->delete(route('employees.clear-all'), ['confirm_clear' => 'CLEAR'])
            ->assertRedirect(route('employees.index'));

        $this->assertNull(Employee::find($freeEmp->id));
        $this->assertSame('inactive', $paidEmp->fresh()->status);
    }
}
