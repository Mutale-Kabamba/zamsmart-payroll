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

class PayrollBulkApplyTest extends TestCase
{
    use RefreshDatabase;

    private CompanyProfile $company;

    private User $admin;

    private PayrollRun $run;

    private PayrollItem $item1;

    private PayrollItem $item2;

    private PayrollItem $item3;

    protected function setUp(): void
    {
        parent::setUp();

        $this->company = CompanyProfile::create([
            'name' => 'BulkPay Co',
            'status' => CompanyProfile::STATUS_APPROVED,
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

        $this->run = PayrollRun::create([
            'company_profile_id' => $this->company->id,
            'period' => '2026-12',
            'pay_date' => '2026-12-28',
            'statutory_rule_version_id' => $rules->id,
            'status' => 'draft',
        ]);

        $this->item1 = $this->makeItem('EMP-001', 'Alice', 8000);
        $this->item2 = $this->makeItem('EMP-002', 'Bob', 9000);
        $this->item3 = $this->makeItem('EMP-003', 'Carol', 10000);
    }

    private function makeItem(string $staffNo, string $first, float $basic): PayrollItem
    {
        $emp = Employee::create([
            'company_profile_id' => $this->company->id,
            'staff_no' => $staffNo,
            'first_name' => $first,
            'last_name' => 'Banda',
            'job_title' => 'Staff',
            'hire_date' => '2026-01-01',
            'status' => 'active',
        ]);

        EmployeeContract::create([
            'employee_id' => $emp->id,
            'contract_type' => 'permanent',
            'basic_salary' => $basic,
            'start_date' => '2026-01-01',
            'is_active' => true,
        ]);

        // The draft run picks up the new hire by itself; set the payslip to known figures.
        return PayrollItem::updateOrCreate([
            'payroll_run_id' => $this->run->id,
            'employee_id' => $emp->id,
        ], [
            'company_profile_id' => $this->company->id,
            'basic_salary' => $basic,
            'working_days_in_month' => 22,
            'gross_pay' => $basic,
            'net_pay' => $basic,
        ]);
    }

    public function test_bulk_apply_once_off_to_selected_employees_does_not_change_contracts(): void
    {
        $this->actingAs($this->admin)
            ->postJson(route('payroll.items.bulk-apply', $this->item1), [
                'scope' => 'selected',
                'target_item_ids' => [$this->item1->id, $this->item2->id],
                'save_to_contract' => false,
                'apply_basic' => false,
                'apply_earnings' => true,
                'apply_deductions' => false,
                'unpaid_leave_days' => 0,
                'overtime_normal_hours' => 0,
                'overtime_holiday_hours' => 0,
                'lines' => [
                    [
                        'category' => 'earning',
                        'code' => 'BONUS',
                        'name' => 'Festive Bonus',
                        'calculation_type' => 'fixed',
                        'rate' => 1000,
                        'quantity' => 1,
                        'is_taxable' => true,
                        'is_pro_rata' => false,
                        'consent_signed' => true,
                    ],
                ],
            ])
            ->assertOk()
            ->assertJson(['updated' => 2]);

        $this->assertTrue($this->item1->fresh()->lines()->where('name', 'Festive Bonus')->exists());
        $this->assertTrue($this->item2->fresh()->lines()->where('name', 'Festive Bonus')->exists());
        $this->assertFalse($this->item3->fresh()->lines()->where('name', 'Festive Bonus')->exists());
        // Once-off must NOT touch recurring contract earnings
        $this->assertEmpty($this->item2->employee->activeContract->fresh()->recurring_earnings);
    }

    public function test_bulk_apply_to_all_with_save_to_contract_updates_basic_and_lines(): void
    {
        $this->actingAs($this->admin)
            ->postJson(route('payroll.items.bulk-apply', $this->item1), [
                'scope' => 'all',
                'save_to_contract' => true,
                'apply_basic' => true,
                'basic_salary' => 12000,
                'apply_earnings' => true,
                'apply_deductions' => true,
                'unpaid_leave_days' => 0,
                'overtime_normal_hours' => 0,
                'overtime_holiday_hours' => 0,
                'lines' => [
                    [
                        'category' => 'earning',
                        'code' => 'HOUSING',
                        'name' => 'Housing Allowance',
                        'calculation_type' => 'fixed',
                        'rate' => 2000,
                        'quantity' => 1,
                        'is_taxable' => true,
                        'is_pro_rata' => true,
                        'consent_signed' => true,
                    ],
                    [
                        'category' => 'deduction',
                        'code' => 'UNION',
                        'name' => 'Union Dues',
                        'calculation_type' => 'fixed',
                        'rate' => 200,
                        'quantity' => 1,
                        'is_taxable' => false,
                        'is_pro_rata' => false,
                        'consent_signed' => true,
                    ],
                ],
            ])
            ->assertOk()
            ->assertJson(['updated' => 3]);

        foreach ([$this->item1, $this->item2, $this->item3] as $item) {
            $contract = $item->employee->activeContract->fresh();
            $this->assertSame(12000.0, (float) $contract->basic_salary);
            $this->assertSame(2000.0, (float) $contract->housing_allowance);
            $this->assertTrue($item->fresh()->lines()->where('name', 'Union Dues')->exists());
        }
    }
}
