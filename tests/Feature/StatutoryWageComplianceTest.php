<?php

namespace Tests\Feature;

use App\Models\CbaWageScale;
use App\Models\CompanyProfile;
use App\Models\Employee;
use App\Models\EmployeeContract;
use App\Models\PayComponent;
use App\Models\PayrollRun;
use App\Models\StatutoryRuleVersion;
use App\Models\User;
use App\Services\AttendanceService;
use App\Services\Payroll\AnomalyDetectionService;
use App\Services\Payroll\PayrollCalculatorService;
use App\Services\Payroll\PayrollRunService;
use App\Support\StatutoryWageSchedule;
use App\Support\Tenant;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StatutoryWageComplianceTest extends TestCase
{
    use RefreshDatabase;

    private CompanyProfile $company;

    private User $admin;

    private StatutoryRuleVersion $rules;

    protected function setUp(): void
    {
        parent::setUp();

        $this->company = CompanyProfile::create([
            'name' => 'ZamSmart Compliance Co',
            'status' => CompanyProfile::STATUS_APPROVED,
            'pay_day' => 28,
            'wcfcb_rate' => 0.015,
            'sdl_applicable' => true,
            'enforce_minimum_wage_as' => 'blocker',
        ]);

        Tenant::set($this->company);

        $this->admin = User::create([
            'name' => 'Admin User',
            'email' => 'admin@compliance.test',
            'password' => bcrypt('password'),
            'role' => User::ROLE_ADMIN,
            'company_profile_id' => $this->company->id,
        ]);
        $this->admin->forceFill(['email_verified_at' => now()])->save();

        $this->rules = StatutoryRuleVersion::create([
            'name' => 'Zambia Statutory 2025/2026',
            'effective_from' => '2025-01-01',
            'is_active' => true,
            'paye_bands' => [
                ['min' => 0, 'max' => 5100, 'rate' => 0.00],
                ['min' => 5100, 'max' => 7100, 'rate' => 0.20],
                ['min' => 7100, 'max' => 9200, 'rate' => 0.30],
                ['min' => 9200, 'max' => null, 'rate' => 0.37],
            ],
            'napsa_employee_rate' => 0.05,
            'napsa_employer_rate' => 0.05,
            'napsa_insurable_ceiling' => 37236.00,
            'napsa_max_employee_contribution' => 1861.80,
            'napsa_base' => 'gross',
            'nhima_employee_rate' => 0.01,
            'nhima_employer_rate' => 0.01,
            'nhima_base' => 'basic',
            'sdl_rate' => 0.005,
            'standard_monthly_hours' => 208.00,
            'shop_standard_monthly_hours' => 195.00,
            'overtime_normal_multiplier' => 1.50,
            'overtime_holiday_multiplier' => 2.00,
            'night_shift_multiplier' => 0.15,
            'minimum_wages' => [
                'domestic' => 1100,
                'general' => 1487,
                'shop' => 1487,
                'skilled' => 2119.23,
                'management' => 0,
            ],
            'minimum_wage_schedules' => StatutoryWageSchedule::defaults(),
        ]);

        PayComponent::ensureDefaultsSeeded();
    }

    private function makeEmployee(array $attrs = [], float $basic = 2000.00): Employee
    {
        $emp = Employee::create(array_merge([
            'staff_no' => 'EMP-'.random_int(1000, 9999),
            'first_name' => 'Test',
            'last_name' => 'Worker',
            'job_title' => 'Staff',
            'job_category' => 'general',
            'payment_method' => 'bank',
            'hire_date' => '2025-01-01',
            'status' => 'active',
        ], $attrs));

        EmployeeContract::create([
            'employee_id' => $emp->id,
            'contract_type' => 'permanent',
            'basic_salary' => $basic,
            'start_date' => '2025-01-01',
            'is_active' => true,
        ]);

        return $emp;
    }

    public function test_sector_hours_divisor_uses_195_for_shop_and_208_for_general(): void
    {
        $calc = app(PayrollCalculatorService::class);
        $shopEmp = $this->makeEmployee(['wage_sector' => 'shop', 'wage_grade' => 'grade_1'], 1950.00);
        $genEmp = $this->makeEmployee(['wage_sector' => 'general', 'wage_grade' => 'grade_1_2'], 2080.00);

        $shopResult = $calc->calculate($shopEmp->activeContract, $this->rules, $this->company, [
            'wage_sector' => 'shop',
            'overtime_normal_hours' => 10,
            'lines' => [],
        ]);
        // 1950 / 195 = K10/hr * 1.5 * 10 = K150
        $this->assertEquals(150.00, $shopResult['overtime_pay']);

        $genResult = $calc->calculate($genEmp->activeContract, $this->rules, $this->company, [
            'wage_sector' => 'general',
            'overtime_normal_hours' => 10,
            'lines' => [],
        ]);
        // 2080 / 208 = K10/hr * 1.5 * 10 = K150
        $this->assertEquals(150.00, $genResult['overtime_pay']);
    }

    public function test_night_shift_differential_calculates_15_percent_alongside_manual_night_allowance(): void
    {
        $calc = app(PayrollCalculatorService::class);
        $emp = $this->makeEmployee(['wage_sector' => 'general', 'wage_grade' => 'grade_1_2', 'is_security_guard' => true], 2080.00);

        $result = $calc->calculate($emp->activeContract, $this->rules, $this->company, [
            'wage_sector' => 'general',
            'night_shift_hours' => 20,
            'lines' => [
                [
                    'category' => 'earning',
                    'code' => 'NIGHT',
                    'name' => 'Manual Night Allowance',
                    'calculation_type' => 'fixed',
                    'rate' => 100.00,
                    'quantity' => 1,
                    'is_taxable' => true,
                    'is_pro_rata' => false,
                ],
            ],
        ]);

        // Hourly = 2080 / 208 = 10.00; 20 * 10 * 0.15 = 30.00
        $this->assertEquals(20.00, $result['night_shift_hours']);
        $this->assertEquals(30.00, $result['night_shift_pay']);
        // Both manual NIGHT (100) and statutory night differential (30) included in gross
        $this->assertEquals(2080.00 + 100.00 + 30.00, $result['gross_pay']);
    }

    public function test_night_window_hours_counts_overlap_between_18_00_and_06_00(): void
    {
        $tz = config('attendance.timezone');
        $in = Carbon::create(2026, 6, 1, 16, 0, 0, $tz);
        $out = Carbon::create(2026, 6, 2, 7, 0, 0, $tz);

        $this->assertEquals(12.00, AttendanceService::nightWindowHours($in, $out));
    }

    public function test_minimum_wage_blocker_can_be_downgraded_to_warning_and_respects_exempt_and_cba(): void
    {
        $this->actingAs($this->admin);

        // Below General Order Grade 4 (K2,119.23)
        $belowEmp = $this->makeEmployee(['wage_sector' => 'general', 'wage_grade' => 'grade_4'], 1800.00);
        // Exempt degree/diploma professional below floor should NOT be flagged
        $exemptEmp = $this->makeEmployee(['wage_sector' => 'general', 'wage_grade' => 'grade_7', 'is_wage_exempt' => true], 1800.00);
        // CBA override for grade_3 raises floor to K4,500
        CbaWageScale::create([
            'cba_name' => 'Mining JIC 2026',
            'sector_name' => 'Mining',
            'grade_code' => 'grade_3',
            'grade_label' => 'Operator L3',
            'monthly_minimum' => 4500.00,
            'is_active' => true,
        ]);
        $cbaEmp = $this->makeEmployee(['wage_sector' => 'general', 'wage_grade' => 'grade_3'], 3000.00);

        $runService = app(PayrollRunService::class);
        $run = $runService->createDraftRun('2026-06');

        $flags = $run->anomalyFlags()->where('code', 'BELOW_MINIMUM_WAGE')->with('employee')->get();
        $this->assertCount(2, $flags); // belowEmp + cbaEmp (exemptEmp skipped!)
        $this->assertTrue($flags->every(fn ($f) => $f->severity === 'blocker'));
        $this->assertStringContainsString('Mining JIC 2026', $flags->firstWhere('employee_id', $cbaEmp->id)->message);

        // Downgrade enforcement to warning
        $this->company->update(['enforce_minimum_wage_as' => 'warning']);
        Tenant::set($this->company->fresh());
        app(AnomalyDetectionService::class)->scan($run->fresh());

        $warnFlags = $run->anomalyFlags()->where('code', 'BELOW_MINIMUM_WAGE')->get();
        $this->assertCount(2, $warnFlags);
        $this->assertTrue($warnFlags->every(fn ($f) => $f->severity === 'warning'));

        // Non-blocking suggestion flag emitted for missing Housing/Transport/Lunch
        $suggestions = $run->anomalyFlags()->where('code', 'SUGGESTED_STATUTORY_ALLOWANCE')->get();
        $this->assertTrue($suggestions->isNotEmpty());
        $this->assertTrue($suggestions->every(fn ($f) => $f->severity === 'info'));
    }

    public function test_statutory_pay_components_catalog_includes_new_defaults(): void
    {
        $codes = PayComponent::query()->pluck('code')->all();
        $this->assertContains('TOOL_ALLOWANCE', $codes);
        $this->assertContains('MACHINE_ALLOWANCE', $codes);
        $this->assertContains('UPSET_ALLOWANCE', $codes);
        $this->assertContains('SUBSISTENCE_FOREIGN', $codes);
    }

    public function test_cba_scale_crud_endpoints(): void
    {
        $this->actingAs($this->admin);

        $this->post(route('settings.cba-scales.store'), [
            'cba_name' => 'Hospitality JIC',
            'sector_name' => 'Hospitality',
            'grade_code' => 'grade_2',
            'grade_label' => 'Front Desk',
            'monthly_minimum' => 3200.00,
        ])->assertRedirect();

        $scale = CbaWageScale::first();
        $this->assertNotNull($scale);
        $this->assertEquals('grade_2', $scale->grade_code);

        $this->patch(route('settings.cba-scales.toggle', $scale))->assertRedirect();
        $this->assertFalse($scale->fresh()->is_active);

        $this->delete(route('settings.cba-scales.destroy', $scale))->assertRedirect();
        $this->assertDatabaseCount('cba_wage_scales', 0);
    }
}
