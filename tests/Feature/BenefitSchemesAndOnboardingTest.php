<?php

namespace Tests\Feature;

use App\Models\BenefitScheme;
use App\Models\CompanyProfile;
use App\Models\CompanyVerificationDocument;
use App\Models\Employee;
use App\Models\EmployeeBenefitEnrollment;
use App\Models\EmployeeContract;
use App\Models\PayrollItem;
use App\Models\PayrollItemBenefit;
use App\Models\PayrollRun;
use App\Models\StatutoryRuleVersion;
use App\Models\User;
use App\Services\BenefitSchemeService;
use App\Support\EmployerRules;
use App\Support\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class BenefitSchemesAndOnboardingTest extends TestCase
{
    use RefreshDatabase;

    private CompanyProfile $company;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->company = CompanyProfile::create([
            'name' => 'ZamBenefit Corp',
            'status' => CompanyProfile::STATUS_APPROVED,
            'napsa_employer_no' => 'NAP-12345',
            'nhima_employer_no' => 'NHI-67890',
        ]);

        Tenant::set($this->company);

        $this->admin = User::factory()->create([
            'company_profile_id' => $this->company->id,
            'role' => User::ROLE_ADMIN,
            'email_verified_at' => now(),
            'must_change_password' => false,
        ]);
    }

    public function test_napsa_and_nhima_numbers_and_certificates_are_required_on_onboarding(): void
    {
        $companyRules = EmployerRules::company();
        $docRules = EmployerRules::documents(true);

        $this->assertContains('required', $companyRules['company.napsa_employer_no']);
        $this->assertContains('required', $companyRules['company.nhima_employer_no']);
        $this->assertArrayHasKey('documents.napsa_certificate', $docRules);
        $this->assertArrayHasKey('documents.nhima_certificate', $docRules);
        $this->assertContains('required', $docRules['documents.napsa_certificate']);
        $this->assertContains('required', $docRules['documents.nhima_certificate']);
        $this->assertArrayHasKey('napsa_certificate', CompanyVerificationDocument::TYPES);
        $this->assertArrayHasKey('nhima_certificate', CompanyVerificationDocument::TYPES);

        $validator = Validator::make(['company' => ['name' => 'Test']], $companyRules);
        $this->assertTrue($validator->errors()->has('company.napsa_employer_no'));
        $this->assertTrue($validator->errors()->has('company.nhima_employer_no'));
    }

    public function test_pre_tax_pension_requires_explicit_zra_approved_confirmation(): void
    {
        // Without ZRA confirmation -> saved as post-tax (tax_deductible = false)
        $this->actingAs($this->admin)
            ->post(route('settings.benefits.store'), [
                'type' => 'pension',
                'name' => 'Unconfirmed Pension',
                'calculation_type' => 'percentage_basic',
                'employee_rate' => 5,
                'employer_rate' => 5,
                'tax_deductible' => '1',
                // zra_approved_confirmed omitted
            ])
            ->assertRedirect();

        $unconfirmed = BenefitScheme::where('name', 'Unconfirmed Pension')->firstOrFail();
        $this->assertFalse($unconfirmed->tax_deductible);
        $this->assertFalse($unconfirmed->zra_approved_confirmed);

        // With explicit ZRA confirmation -> saved as pre-tax
        $this->actingAs($this->admin)
            ->post(route('settings.benefits.store'), [
                'type' => 'pension',
                'name' => 'Saturnia ZRA Approved',
                'calculation_type' => 'percentage_basic',
                'employee_rate' => 5,
                'employer_rate' => 5,
                'tax_deductible' => '1',
                'zra_approved_confirmed' => '1',
            ])
            ->assertRedirect();

        $approved = BenefitScheme::where('name', 'Saturnia ZRA Approved')->firstOrFail();
        $this->assertTrue($approved->tax_deductible);
        $this->assertTrue($approved->zra_approved_confirmed);
    }

    public function test_benefit_scheme_payroll_line_and_snapshot_and_remittance_export(): void
    {
        $scheme = BenefitScheme::create([
            'company_profile_id' => $this->company->id,
            'type' => 'health_insurance',
            'name' => 'Madison Health Gold',
            'provider_name' => 'Madison Health',
            'calculation_type' => 'fixed',
            'employee_rate' => 350,
            'employer_rate' => 650,
            'requires_consent' => true,
            'is_active' => true,
        ]);

        $employee = Employee::create([
            'company_profile_id' => $this->company->id,
            'staff_no' => 'EMP-001',
            'first_name' => 'Chanda',
            'last_name' => 'Mulenga',
            'job_title' => 'Analyst',
            'hire_date' => '2026-01-01',
            'status' => 'active',
        ]);

        $contract = EmployeeContract::create([
            'employee_id' => $employee->id,
            'contract_type' => 'permanent',
            'basic_salary' => 10000,
            'start_date' => '2026-01-01',
            'is_active' => true,
        ]);

        EmployeeBenefitEnrollment::create([
            'company_profile_id' => $this->company->id,
            'employee_id' => $employee->id,
            'benefit_scheme_id' => $scheme->id,
            'member_number' => 'MH-9001',
            'consent_signed' => true,
            'is_active' => true,
        ]);

        $service = app(BenefitSchemeService::class);
        $lines = $service->payrollLines($employee, $contract, '2026-12');
        $this->assertCount(1, $lines);
        $this->assertSame('deduction', $lines[0]['category']);
        $this->assertSame(350.0, $lines[0]['rate']); // Employee share only

        $rules = StatutoryRuleVersion::create([
            'name' => 'Test Rules',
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
            'status' => 'draft',
        ]);

        $item = PayrollItem::create([
            'company_profile_id' => $this->company->id,
            'payroll_run_id' => $run->id,
            'employee_id' => $employee->id,
            'basic_salary' => 10000,
            'gross_pay' => 10000,
            'net_pay' => 9050,
        ]);

        $service->syncItemSnapshot($item, $employee, '2026-12');
        $snapshot = PayrollItemBenefit::firstOrFail();
        $this->assertSame(350.0, $snapshot->employee_amount);
        $this->assertSame(650.0, $snapshot->employer_amount);
        $this->assertSame('MH-9001', $snapshot->member_number);

        $this->actingAs($this->admin)
            ->get(route('payroll.benefits.remittance', [$run, $scheme]))
            ->assertOk()
            ->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
    }
}
