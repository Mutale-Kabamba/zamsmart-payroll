<?php

namespace Tests\Feature;

use App\Models\BenefitScheme;
use App\Models\CompanyProfile;
use App\Models\Employee;
use App\Models\EmployeeContract;
use App\Models\StatutoryRuleVersion;
use App\Models\User;
use App\Services\Payroll\AnomalyDetectionService;
use App\Services\Payroll\PayrollCalculatorService;
use App\Services\Payroll\PayrollRunService;
use App\Services\Payroll\StatutoryExportService;
use App\Support\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NapsaExemptionTest extends TestCase
{
    use RefreshDatabase;

    private CompanyProfile $company;

    private User $admin;

    private StatutoryRuleVersion $rules;

    protected function setUp(): void
    {
        parent::setUp();

        $this->company = CompanyProfile::create([
            'name' => 'Zambia Exempt Test Ltd',
            'status' => CompanyProfile::STATUS_APPROVED,
            'pay_day' => 28,
            'wcfcb_rate' => 0.015,
            'sdl_applicable' => true,
        ]);
        Tenant::set($this->company);

        $this->admin = User::create([
            'name' => 'HR Admin',
            'email' => 'hr@exempt.test',
            'password' => bcrypt('password'),
            'role' => User::ROLE_ADMIN,
            'company_profile_id' => $this->company->id,
        ]);
        $this->admin->forceFill(['email_verified_at' => now()])->save();

        $this->rules = StatutoryRuleVersion::create([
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

    public function test_exempt_employee_pays_zero_napsa_while_non_exempt_pays_napsa(): void
    {
        $exempt = Employee::create([
            'company_profile_id' => $this->company->id,
            'staff_no' => 'EMP-PSPF',
            'first_name' => 'Chanda',
            'last_name' => 'Banda',
            'job_title' => 'Senior Officer',
            'hire_date' => '1997-04-01',
            'status' => 'active',
            'tpin' => '1000000001',
            'nhima_number' => 'NH-001',
            'napsa_exempt' => true,
            'napsa_exemption_category' => 'pspf_pre_2000',
            'napsa_exemption_ref' => 'PSPF-1997-11',
            'napsa_exemption_scheme_joined_at' => '1997-04-01',
        ]);
        $exemptContract = EmployeeContract::create([
            'employee_id' => $exempt->id,
            'basic_salary' => 10000,
            'contract_type' => 'permanent',
            'start_date' => '1997-04-01',
            'is_active' => true,
        ]);

        $regular = Employee::create([
            'company_profile_id' => $this->company->id,
            'staff_no' => 'EMP-REG',
            'first_name' => 'Mwamba',
            'last_name' => 'Phiri',
            'job_title' => 'Analyst',
            'hire_date' => '2023-05-01',
            'status' => 'active',
            'tpin' => '1000000002',
            'napsa_ssn' => 'NAP-002',
            'nhima_number' => 'NH-002',
            'napsa_exempt' => false,
        ]);
        $regularContract = EmployeeContract::create([
            'employee_id' => $regular->id,
            'basic_salary' => 10000,
            'contract_type' => 'permanent',
            'start_date' => '2023-05-01',
            'is_active' => true,
        ]);

        $calc = app(PayrollCalculatorService::class);
        $exemptResult = $calc->calculate($exemptContract->load('employee'), $this->rules, $this->company, ['napsa_exempt' => true]);
        $regularResult = $calc->calculate($regularContract->load('employee'), $this->rules, $this->company, ['napsa_exempt' => false]);

        $this->assertSame(0.0, (float) $exemptResult['napsa_employee']);
        $this->assertSame(0.0, (float) $exemptResult['napsa_employer']);
        $this->assertSame(0.0, (float) $exemptResult['napsa_insurable']);
        $this->assertSame(100.0, (float) $exemptResult['nhima_employee']); // NHIMA still charged

        $this->assertSame(500.0, (float) $regularResult['napsa_employee']);
        $this->assertSame(500.0, (float) $regularResult['napsa_employer']);
    }

    public function test_anomalies_suppress_missing_napsa_ssn_and_flag_unverified_exemption(): void
    {
        $exemptNoProof = Employee::create([
            'company_profile_id' => $this->company->id,
            'staff_no' => 'EMP-EX2',
            'first_name' => 'Lombe',
            'last_name' => 'Tembo',
            'job_title' => 'Director',
            'hire_date' => '1998-01-15',
            'status' => 'active',
            'tpin' => '1000000003',
            'nhima_number' => 'NH-003',
            'napsa_exempt' => true,
            'napsa_exemption_category' => 'pspf_pre_2000',
            'napsa_exemption_scheme_joined_at' => '2005-03-01', // Post-2000 warning!
        ]);
        EmployeeContract::create([
            'employee_id' => $exemptNoProof->id,
            'basic_salary' => 12000,
            'contract_type' => 'permanent',
            'start_date' => '1998-01-15',
            'is_active' => true,
        ]);

        $run = app(PayrollRunService::class)->createDraftRun('2026-12', '2026-12-28');
        app(AnomalyDetectionService::class)->scan($run);

        $codes = $run->anomalyFlags()->pluck('code')->all();
        $this->assertNotContains('MISSING_STATUTORY_ID', $codes); // NAPSA SSN suppressed
        $this->assertContains('NAPSA_EXEMPT_UNVERIFIED', $codes); // Missing ref/document warning
        $this->assertContains('NAPSA_EXEMPT_DATE_CHECK', $codes); // Joined after Feb 2000 warning
    }

    public function test_napsa_return_excludes_exempt_staff_and_quick_providers_include_pspf_and_ops(): void
    {
        $exempt = Employee::create([
            'company_profile_id' => $this->company->id,
            'staff_no' => 'EMP-EX3',
            'first_name' => 'Exempt',
            'last_name' => 'Member',
            'job_title' => 'Manager',
            'hire_date' => '1995-01-01',
            'status' => 'active',
            'napsa_exempt' => true,
            'napsa_exemption_category' => 'lasf_pre_2000',
            'napsa_exemption_ref' => 'LASF-95',
        ]);
        EmployeeContract::create([
            'employee_id' => $exempt->id,
            'basic_salary' => 8000,
            'contract_type' => 'permanent',
            'start_date' => '1995-01-01',
            'is_active' => true,
        ]);

        $regular = Employee::create([
            'company_profile_id' => $this->company->id,
            'staff_no' => 'EMP-REG3',
            'first_name' => 'Regular',
            'last_name' => 'Member',
            'job_title' => 'Staff',
            'hire_date' => '2022-01-01',
            'status' => 'active',
            'napsa_ssn' => 'NAP-333',
            'napsa_exempt' => false,
        ]);
        EmployeeContract::create([
            'employee_id' => $regular->id,
            'basic_salary' => 8000,
            'contract_type' => 'permanent',
            'start_date' => '2022-01-01',
            'is_active' => true,
        ]);

        $run = app(PayrollRunService::class)->createDraftRun('2026-12', '2026-12-28');
        $run->load(['items.employee', 'statutoryRuleVersion']);
        [, , $rows] = app(StatutoryExportService::class)->build($run, 'napsa');

        $this->assertCount(1, $rows);
        $this->assertSame('Regular Member', $rows[0][2]);

        // Quick providers include PSPF and OPS (2026)
        $providerNames = array_column(BenefitScheme::QUICK_PROVIDERS, 'provider_name');
        $this->assertContains('PSPF', $providerNames);
        $this->assertContains('OPS', $providerNames);
        $this->assertContains('LASF', $providerNames);
    }
}
