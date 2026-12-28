<?php

namespace Tests\Feature;

use App\Models\CompanyProfile;
use App\Models\Employee;
use App\Models\EmployeeContract;
use App\Models\User;
use App\Support\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmployeeProfileTest extends TestCase
{
    use RefreshDatabase;

    private CompanyProfile $company;

    private User $admin;

    private User $empUser;

    private Employee $employee;

    protected function setUp(): void
    {
        parent::setUp();

        $this->company = CompanyProfile::create([
            'name' => 'ZamSmart Profile Ltd',
            'status' => CompanyProfile::STATUS_APPROVED,
            'pay_day' => 28,
            'wcfcb_rate' => 0.015,
            'sdl_applicable' => true,
        ]);
        Tenant::set($this->company);

        $this->admin = User::create([
            'name' => 'Admin User',
            'email' => 'admin@profile.zm',
            'password' => bcrypt('password'),
            'role' => User::ROLE_ADMIN,
            'company_profile_id' => $this->company->id,
        ]);
        $this->admin->forceFill(['email_verified_at' => now()])->save();

        $this->empUser = User::create([
            'name' => 'Thandiwe Zulu',
            'email' => 'thandiwe@profile.zm',
            'password' => bcrypt('password'),
            'role' => User::ROLE_EMPLOYEE,
            'company_profile_id' => $this->company->id,
        ]);
        $this->empUser->forceFill(['email_verified_at' => now()])->save();

        $this->employee = Employee::create([
            'company_profile_id' => $this->company->id,
            'user_id' => $this->empUser->id,
            'staff_no' => 'EMP-010',
            'first_name' => 'Thandiwe',
            'last_name' => 'Zulu',
            'nrc_number' => '334455/10/1',
            'job_title' => 'HR Officer',
            'department' => 'Human Resources',
            'whatsapp_phone' => '0971234567',
            'hire_date' => '2024-06-01',
            'status' => 'active',
            'annual_leave_balance' => 10.0,
        ]);

        EmployeeContract::create([
            'employee_id' => $this->employee->id,
            'contract_type' => 'permanent',
            'basic_salary' => 14000.00,
            'housing_allowance' => 3000.00,
            'start_date' => '2024-06-01',
            'is_active' => true,
        ]);
    }

    public function test_admin_can_view_and_quick_update_employee_profile(): void
    {
        $this->actingAs($this->admin)
            ->get(route('employees.show', $this->employee))
            ->assertOk()
            ->assertSee('Thandiwe Zulu', false)
            ->assertSee('Monthly Gross Payout', false)
            ->assertSee('K17,000.00', false)
            ->assertSee('Profile Completeness', false);

        $this->actingAs($this->admin)
            ->patchJson(route('employees.quick-update', $this->employee), [
                'job_title' => 'Senior HR Officer',
                'department' => 'People & Culture',
            ])
            ->assertOk()
            ->assertJson(['ok' => true]);

        $this->assertSame('Senior HR Officer', $this->employee->fresh()->job_title);
        $this->assertSame('People & Culture', $this->employee->fresh()->department);
        $this->assertDatabaseHas('departments', ['name' => 'People & Culture']);
    }

    public function test_employee_can_view_own_profile_and_update_phone_but_not_admin_routes(): void
    {
        $this->actingAs($this->empUser)
            ->get(route('portal.profile'))
            ->assertOk()
            ->assertSee('Thandiwe Zulu', false)
            ->assertSee('Employment Letter PDF', false)
            ->assertSee('Monthly Gross Payout', false);

        $this->actingAs($this->empUser)
            ->patchJson(route('portal.profile.contact'), [
                'whatsapp_phone' => '0969998888',
            ])
            ->assertOk()
            ->assertJson(['ok' => true]);

        $this->assertSame('0969998888', $this->employee->fresh()->whatsapp_phone);

        // Employee cannot hit admin quick-update route
        $this->actingAs($this->empUser)
            ->patchJson(route('employees.quick-update', $this->employee), [
                'job_title' => 'CEO',
            ])
            ->assertForbidden();
    }
}
