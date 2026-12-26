<?php

namespace Tests\Feature;

use App\Models\CompanyProfile;
use App\Models\Employee;
use App\Models\EmployeeContract;
use App\Models\PayAdjustmentBatch;
use App\Models\PayComponent;
use App\Models\ScheduledPayAdjustment;
use App\Models\StatutoryRuleVersion;
use App\Models\User;
use App\Services\Payroll\PayAdjustmentService;
use App\Services\Payroll\PayrollRunService;
use App\Support\StatutoryWageSchedule;
use App\Support\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PayAdjustmentWizardTest extends TestCase
{
    use RefreshDatabase;

    private CompanyProfile $company;

    private User $admin;

    private User $hr;

    private Employee $emp1;

    private Employee $emp2;

    protected function setUp(): void
    {
        parent::setUp();

        $this->company = CompanyProfile::create([
            'name' => 'Wizard Test Co',
            'status' => CompanyProfile::STATUS_APPROVED,
            'pay_day' => 28,
            'wcfcb_rate' => 0.015,
            'sdl_applicable' => true,
        ]);
        Tenant::set($this->company);

        $this->admin = User::create([
            'name' => 'Admin User',
            'email' => 'admin@wizard.test',
            'password' => bcrypt('password'),
            'role' => User::ROLE_ADMIN,
            'company_profile_id' => $this->company->id,
        ]);
        $this->admin->forceFill(['email_verified_at' => now()])->save();

        $this->hr = User::create([
            'name' => 'HR User',
            'email' => 'hr@wizard.test',
            'password' => bcrypt('password'),
            'role' => User::ROLE_HR,
            'company_profile_id' => $this->company->id,
        ]);
        $this->hr->forceFill(['email_verified_at' => now()])->save();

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

        PayComponent::ensureDefaultsSeeded();

        $this->emp1 = $this->makeEmployee('EMP-001', 'Alice', 5000.00);
        $this->emp2 = $this->makeEmployee('EMP-002', 'Bob', 4000.00);
    }

    private function makeEmployee(string $no, string $first, float $basic): Employee
    {
        $e = Employee::create([
            'staff_no' => $no,
            'first_name' => $first,
            'last_name' => 'Tester',
            'job_title' => 'Officer',
            'job_category' => 'general',
            'wage_sector' => 'general',
            'wage_grade' => 'grade_5',
            'payment_method' => 'bank',
            'hire_date' => '2025-01-01',
            'status' => 'active',
        ]);
        EmployeeContract::create([
            'employee_id' => $e->id,
            'contract_type' => 'permanent',
            'basic_salary' => $basic,
            'start_date' => '2025-01-01',
            'is_active' => true,
        ]);

        return $e;
    }

    public function test_wizard_page_renders_for_hr_and_admin(): void
    {
        $this->actingAs($this->hr)->get(route('payroll.adjustments.index'))->assertOk();
        $this->actingAs($this->admin)->get(route('payroll.adjustments.index'))->assertOk();
    }

    public function test_hr_initiates_contract_increment_admin_approves_and_reverts(): void
    {
        $service = app(PayAdjustmentService::class);

        $batch = $service->createBatch([
            'title' => '10% Annual Increment',
            'scope' => 'contract',
            'target_type' => 'all',
            'target_employee_ids' => [$this->emp1->id, $this->emp2->id],
            'rules' => [
                'basic_pay' => [
                    'enabled' => true,
                    'mode' => 'increase_percent',
                    'value' => 10,
                    'round_to' => 0,
                ],
                'lines' => [],
            ],
        ], $this->hr);

        $this->assertEquals(PayAdjustmentBatch::STATUS_PENDING, $batch->status);
        $this->assertEquals(5000.00, (float) $this->emp1->fresh()->activeContract->basic_salary);

        // Admin approves & applies
        $service->approveAndApply($batch, $this->admin);
        $this->assertEquals(5500.00, (float) $this->emp1->fresh()->activeContract->basic_salary);
        $this->assertEquals(4400.00, (float) $this->emp2->fresh()->activeContract->basic_salary);

        // Revert restores original contract values
        $service->revert($batch->fresh(), $this->admin);
        $this->assertEquals(PayAdjustmentBatch::STATUS_REVERTED, $batch->fresh()->status);
        $this->assertEquals(5000.00, (float) $this->emp1->fresh()->activeContract->basic_salary);
        $this->assertEquals(4000.00, (float) $this->emp2->fresh()->activeContract->basic_salary);
    }

    public function test_basic_pay_change_is_blocked_for_non_contract_scopes(): void
    {
        $this->expectException(\RuntimeException::class);

        app(PayAdjustmentService::class)->createBatch([
            'title' => 'Illegal Temp Basic',
            'scope' => 'seasonal',
            'start_period' => '2026-12',
            'end_period' => '2027-02',
            'target_type' => 'one',
            'target_employee_ids' => [$this->emp1->id],
            'rules' => [
                'basic_pay' => ['enabled' => true, 'mode' => 'increase_fixed', 'value' => 500],
                'lines' => [],
            ],
        ], $this->admin);
    }

    public function test_seasonal_allowance_applies_only_within_period_window_and_can_be_reverted(): void
    {
        $service = app(PayAdjustmentService::class);

        $batch = $service->createBatch([
            'title' => 'Peak Season Bonus Allowance',
            'scope' => 'seasonal',
            'start_period' => '2026-11',
            'end_period' => '2027-01',
            'target_type' => 'all',
            'target_employee_ids' => [$this->emp1->id, $this->emp2->id],
            'rules' => [
                'basic_pay' => ['enabled' => false],
                'lines' => [
                    [
                        'action' => 'add',
                        'category' => 'earning',
                        'code' => 'PEAK_ALLOW',
                        'name' => 'Peak Season Allowance',
                        'calculation_type' => 'fixed',
                        'rate' => 300.00,
                        'quantity' => 1,
                        'is_taxable' => true,
                    ],
                ],
            ],
        ], $this->hr);

        $service->approveAndApply($batch, $this->admin);
        $this->assertEquals(2, ScheduledPayAdjustment::where('is_active', true)->count());

        // Inside window (2026-12) -> included automatically in draft run
        $decRun = app(PayrollRunService::class)->createDraftRun('2026-12');
        $decItem = $decRun->items()->where('employee_id', $this->emp1->id)->first();
        $this->assertTrue($decItem->lines()->where('code', 'PEAK_ALLOW')->exists());

        // Outside window (2027-02) -> NOT included
        $febRun = app(PayrollRunService::class)->createDraftRun('2027-02');
        $febItem = $febRun->items()->where('employee_id', $this->emp1->id)->first();
        $this->assertFalse($febItem->lines()->where('code', 'PEAK_ALLOW')->exists());

        // Revert deactivates scheduled rows
        $service->revert($batch->fresh(), $this->admin);
        $this->assertEquals(0, ScheduledPayAdjustment::where('is_active', true)->count());
    }

    public function test_hr_cannot_approve_or_revert_batch(): void
    {
        $batch = app(PayAdjustmentService::class)->createBatch([
            'title' => 'HR Cannot Self-Approve',
            'scope' => 'contract',
            'target_type' => 'one',
            'target_employee_ids' => [$this->emp1->id],
            'rules' => [
                'basic_pay' => ['enabled' => true, 'mode' => 'increase_fixed', 'value' => 200],
                'lines' => [],
            ],
        ], $this->hr);

        $this->actingAs($this->hr)
            ->post(route('payroll.adjustments.approve', $batch))
            ->assertForbidden();
    }

    public function test_admin_immediate_apply_updates_employee_list_basic_pay(): void
    {
        $this->actingAs($this->admin)
            ->post(route('payroll.adjustments.store'), [
                'title' => 'Immediate Increment',
                'scope' => 'contract',
                'target_type' => 'selected',
                'target_employee_ids' => [$this->emp1->id],
                'basic_enabled' => '1',
                'basic_mode' => 'increase_fixed',
                'basic_value' => 750,
                'apply_immediately' => '1',
            ])
            ->assertRedirect(route('payroll.adjustments.index'));

        $this->assertEquals(5750.00, (float) $this->emp1->fresh()->activeContract->basic_salary);

        $this->actingAs($this->admin)
            ->get(route('employees.index'))
            ->assertOk()
            ->assertSee('5,750.00', false);
    }
}
