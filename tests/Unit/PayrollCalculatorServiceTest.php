<?php

namespace Tests\Unit;

use App\Models\CompanyProfile;
use App\Models\Employee;
use App\Models\EmployeeContract;
use App\Models\StatutoryRuleVersion;
use App\Services\Payroll\AnomalyDetectionService;
use App\Services\Payroll\PayrollCalculatorService;
use App\Services\Payroll\PayrollRunService;
use App\Support\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PayrollCalculatorServiceTest extends TestCase
{
    use RefreshDatabase;

    private function makeCompany(): CompanyProfile
    {
        $company = CompanyProfile::create([
            'name' => 'Test Employer Ltd',
            'status' => CompanyProfile::STATUS_APPROVED,
            'pay_day' => 28,
            'wcfcb_rate' => 0.015,
        ]);
        Tenant::set($company);

        return $company;
    }

    private function makeRules(): StatutoryRuleVersion
    {
        return StatutoryRuleVersion::create([
            'name' => 'Zambia 2025/2026',
            'effective_from' => '2025-01-01',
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
            'overtime_normal_multiplier' => 1.5,
            'overtime_holiday_multiplier' => 2.0,
            'standard_monthly_hours' => 195.0,
            'annual_leave_days_per_month' => 2.0,
            'minimum_wages' => ['general' => 2313.00, 'management' => 5000.00],
            'is_active' => true,
        ]);
    }

    public function test_progressive_paye_bands_are_calculated_accurately(): void
    {
        $calc = new PayrollCalculatorService();
        $rules = $this->makeRules();

        // K5,100 -> K0 tax
        $this->assertEquals(0.00, $calc->calculatePaye(5100.00, $rules->paye_bands));

        // K6,100 -> 20% of 1,000 = K200
        $this->assertEquals(200.00, $calc->calculatePaye(6100.00, $rules->paye_bands));

        // K9,200 -> 20% of 2,000 (400) + 30% of 2,100 (630) = K1,030
        $this->assertEquals(1030.00, $calc->calculatePaye(9200.00, $rules->paye_bands));

        // K15,000 -> 1,030 + 37% of 5,800 (2,146) = K3,176
        $this->assertEquals(3176.00, $calc->calculatePaye(15000.00, $rules->paye_bands));
    }

    public function test_napsa_ceiling_and_nhima_uncapped_and_gratuity_for_high_earner(): void
    {
        $calc = new PayrollCalculatorService();
        $rules = $this->makeRules();
        $company = $this->makeCompany();

        $contract = new EmployeeContract([
            'contract_type' => 'fixed_term',
            'basic_salary' => 40000.00,
            'housing_allowance' => 5000.00,
            'transport_allowance' => 0,
            'other_taxable_allowances' => 0,
            'non_taxable_allowances' => 0,
            'gratuity_rate' => 0.25,
            'recurring_deductions' => [],
        ]);

        $result = $calc->calculate($contract, $rules, $company);

        // Gross = 45,000 -> exceeds NAPSA ceiling (37,236), so capped at 1,861.80
        $this->assertEquals(45000.00, $result['gross_pay']);
        $this->assertEquals(1861.80, $result['napsa_employee']);
        $this->assertEquals(1861.80, $result['napsa_employer']);

        // NHIMA = 1% of basic (40,000) = 400.00 (uncapped)
        $this->assertEquals(400.00, $result['nhima_employee']);
        $this->assertEquals(400.00, $result['nhima_employer']);

        // Gratuity accrual = 25% of 40,000 = 10,000.00
        $this->assertEquals(10000.00, $result['gratuity_accrual']);
    }

    public function test_percentage_of_gross_earning_uses_gross_not_basic(): void
    {
        $calc = new PayrollCalculatorService();
        $rules = $this->makeRules();
        $company = $this->makeCompany();

        $contract = new EmployeeContract([
            'contract_type' => 'permanent',
            'basic_salary' => 10000.00,
            'gratuity_rate' => 0,
            'recurring_deductions' => [],
        ]);

        $result = $calc->calculate($contract, $rules, $company, [
            'lines' => [
                ['category' => 'earning', 'code' => 'COMMISSION', 'name' => 'Commission', 'calculation_type' => 'percentage_gross', 'rate' => 10],
                ['category' => 'earning', 'code' => 'HOUSING', 'name' => 'Housing', 'calculation_type' => 'fixed', 'rate' => 2000],
                ['category' => 'earning', 'code' => 'ACTING', 'name' => 'Acting', 'calculation_type' => 'percentage_basic', 'rate' => 15],
            ],
        ]);

        // Base gross = 10,000 basic + 2,000 housing + 1,500 acting = 13,500 -> commission 10% = 1,350
        $lines = collect($result['computed_lines'])->keyBy('code');
        $this->assertSame(['COMMISSION', 'HOUSING', 'ACTING'], collect($result['computed_lines'])->pluck('code')->all());
        $this->assertEquals(1350.00, $lines['COMMISSION']['amount']);
        $this->assertEquals(1500.00, $lines['ACTING']['amount']);
        $this->assertEquals(14850.00, $result['gross_pay']);
    }

    public function test_overtime_and_unpaid_leave_pro_rata(): void
    {
        $calc = new PayrollCalculatorService();
        $rules = $this->makeRules();
        $company = $this->makeCompany();

        $contract = new EmployeeContract([
            'contract_type' => 'permanent',
            'basic_salary' => 19500.00, // Hourly rate = 100.00
            'housing_allowance' => 0,
            'transport_allowance' => 0,
            'other_taxable_allowances' => 0,
            'non_taxable_allowances' => 0,
            'gratuity_rate' => 0,
            'recurring_deductions' => [],
        ]);

        $result = $calc->calculate($contract, $rules, $company, [
            'working_days_in_month' => 22,
            'unpaid_leave_days' => 2, // 20/22 pro-rata
            'overtime_normal_hours' => 10, // 10 * 100 * 1.5 = 1,500
            'overtime_holiday_hours' => 5, // 5 * 100 * 2.0 = 1,000
        ]);

        $this->assertEquals(2500.00, $result['overtime_pay']);
        $this->assertEquals(round(19500.00 * (20 / 22), 2), $result['basic_salary']);
        $this->assertEquals(0.00, $result['gratuity_accrual']);
    }

    public function test_anomaly_detection_flags_minimum_wage_and_missing_consent(): void
    {
        $this->makeRules();
        $this->makeCompany();

        $emp = Employee::create([
            'staff_no' => 'TEST-01',
            'first_name' => 'John',
            'last_name' => 'Test',
            'job_title' => 'Cleaner',
            'job_category' => 'general',
            'hire_date' => '2025-01-01',
            'status' => 'active',
        ]);

        EmployeeContract::create([
            'employee_id' => $emp->id,
            'contract_type' => 'permanent',
            'basic_salary' => 1200.00, // Below the General Order floor (K1,487)
            'recurring_deductions' => [
                ['name' => 'Damage Recovery', 'amount' => 200.00, 'consent_signed' => false],
            ],
            'start_date' => '2025-01-01',
            'is_active' => true,
        ]);

        $runService = new PayrollRunService(new PayrollCalculatorService(), new AnomalyDetectionService(), new \App\Services\LoanService());
        $run = $runService->createDraftRun('2026-12');

        $codes = $run->anomalyFlags->pluck('code')->all();
        $this->assertContains('BELOW_MINIMUM_WAGE', $codes);
        $this->assertContains('MISSING_DEDUCTION_CONSENT', $codes);
        $this->assertContains('MISSING_STATUTORY_ID', $codes);
    }
}
