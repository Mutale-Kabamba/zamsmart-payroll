<?php

namespace Tests\Feature;

use App\Models\CompanyProfile;
use App\Models\Employee;
use App\Models\EmployeeContract;
use App\Models\User;
use App\Support\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PortalEmploymentLetterTest extends TestCase
{
    use RefreshDatabase;

    public function test_employee_can_view_ytd_card_and_download_employment_letter_pdf(): void
    {
        $company = CompanyProfile::create([
            'name' => 'ZamSmart Demo Ltd',
            'status' => CompanyProfile::STATUS_APPROVED,
            'pay_day' => 28,
            'wcfcb_rate' => 0.015,
            'sdl_applicable' => true,
        ]);
        Tenant::set($company);

        $user = User::create([
            'name' => 'Mutale Phiri',
            'email' => 'mutale@demo.zm',
            'password' => bcrypt('password'),
            'role' => User::ROLE_EMPLOYEE,
            'company_profile_id' => $company->id,
        ]);
        $user->forceFill(['email_verified_at' => now()])->save();

        $employee = Employee::create([
            'company_profile_id' => $company->id,
            'user_id' => $user->id,
            'staff_no' => 'EMP-77',
            'first_name' => 'Mutale',
            'last_name' => 'Phiri',
            'nrc_number' => '456789/10/1',
            'job_title' => 'Product Designer',
            'department' => 'Product',
            'hire_date' => '2024-03-01',
            'status' => 'active',
            'annual_leave_balance' => 8.0,
        ]);

        EmployeeContract::create([
            'employee_id' => $employee->id,
            'contract_type' => 'permanent',
            'basic_salary' => 15000.00,
            'housing_allowance' => 2000.00,
            'start_date' => '2024-03-01',
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->get(route('portal.documents'))
            ->assertOk()
            ->assertSee('Instant Official Letters', false)
            ->assertSee('Download Employment Letter PDF', false);

        $response = $this->actingAs($user)
            ->get(route('portal.letters.employment', [
                'addressed_to' => 'Zanaco Loans Department',
                'purpose' => 'Car loan',
            ]));

        $response->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $response->headers->get('Content-Type'));
        $this->assertStringContainsString('Employment_Letter_Mutale_Phiri.pdf', (string) $response->headers->get('Content-Disposition'));
    }
}
