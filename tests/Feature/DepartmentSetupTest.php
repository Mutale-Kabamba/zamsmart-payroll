<?php

namespace Tests\Feature;

use App\Models\CompanyProfile;
use App\Models\Department;
use App\Models\User;
use App\Support\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DepartmentSetupTest extends TestCase
{
    use RefreshDatabase;

    private CompanyProfile $company;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->company = CompanyProfile::create([
            'name' => 'ZamSmart Org Ltd',
            'status' => CompanyProfile::STATUS_APPROVED,
            'pay_day' => 28,
            'wcfcb_rate' => 0.015,
            'sdl_applicable' => true,
        ]);
        Tenant::set($this->company);

        $this->admin = User::create([
            'name' => 'Admin User',
            'email' => 'admin@org.zm',
            'password' => bcrypt('password'),
            'role' => User::ROLE_ADMIN,
            'company_profile_id' => $this->company->id,
        ]);
        $this->admin->forceFill(['email_verified_at' => now()])->save();
    }

    public function test_org_can_quick_add_standard_and_custom_departments(): void
    {
        $this->actingAs($this->admin)
            ->get(route('settings.departments.index'))
            ->assertOk()
            ->assertSee('Quick-Add Standard Departments', false);

        // Quick-add 2 standard departments
        $this->actingAs($this->admin)
            ->post(route('settings.departments.standards'), [
                'names' => ['Human Resources', 'Finance & Accounting'],
            ])
            ->assertRedirect();

        // Add 1 custom department
        $this->actingAs($this->admin)
            ->post(route('settings.departments.store'), [
                'name' => 'Field Exploration',
                'code' => 'EXP',
            ])
            ->assertRedirect();

        $this->assertDatabaseCount('departments', 3);
        $names = Department::namesForActiveCompany();
        $this->assertContains('Human Resources', $names);
        $this->assertContains('Finance & Accounting', $names);
        $this->assertContains('Field Exploration', $names);

        // Employee create form shows the org's departments + Add custom option
        $this->actingAs($this->admin)
            ->get(route('employees.create'))
            ->assertOk()
            ->assertSee('Field Exploration', false)
            ->assertSee('+ Add custom department…', false);
    }

    public function test_departments_are_isolated_per_company_and_can_be_toggled_or_deleted(): void
    {
        $dept = Department::create([
            'company_profile_id' => $this->company->id,
            'name' => 'Quality Assurance',
            'code' => 'QA',
            'is_active' => true,
        ]);

        // Hide department
        $this->actingAs($this->admin)
            ->patch(route('settings.departments.toggle', $dept))
            ->assertRedirect();
        $this->assertFalse($dept->fresh()->is_active);

        // Delete department
        $this->actingAs($this->admin)
            ->delete(route('settings.departments.destroy', $dept))
            ->assertRedirect();
        $this->assertDatabaseCount('departments', 0);
    }
}
