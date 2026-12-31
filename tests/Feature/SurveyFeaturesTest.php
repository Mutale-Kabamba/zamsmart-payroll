<?php

namespace Tests\Feature;

use App\Models\CompanyProfile;
use App\Models\DisciplinaryRecord;
use App\Models\Employee;
use App\Models\EmployeeContract;
use App\Models\LeaveRequest;
use App\Models\User;
use App\Services\LeaveService;
use App\Services\Payroll\PayrollRunService;
use App\Support\Tenant;
use Database\Seeders\StatutoryRulesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SurveyFeaturesTest extends TestCase
{
    use RefreshDatabase;

    private CompanyProfile $company;
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(StatutoryRulesSeeder::class);

        $this->company = CompanyProfile::create([
            'name' => 'Survey Test Ltd',
            'status' => CompanyProfile::STATUS_APPROVED,
            'pay_day' => 28,
            'wcfcb_rate' => 0.015,
            'sdl_applicable' => true,
        ]);
        $this->admin = User::create([
            'name' => 'Admin',
            'email' => 'admin@survey.zm',
            'password' => bcrypt('password'),
            'role' => User::ROLE_ADMIN,
            'company_profile_id' => $this->company->id,
        ]);
        $this->admin->forceFill(['email_verified_at' => now()])->save();
        Tenant::set($this->company);
    }

    public function test_contributors_seeded_correctly_without_tina(): void
    {
        $this->get(route('contributors.index'))
            ->assertOk()
            ->assertSee('Katongo Mabengwa')
            ->assertSee('Taonga Peters')
            ->assertSee('Jabulani Malambo')
            ->assertSee('Antony Ranjan')
            ->assertSee('Hope Mwamba')
            ->assertDontSee('Tina Ngindu');
    }

    public function test_leave_overlap_reconciliation_and_disciplinary_log(): void
    {
        $e1 = Employee::create([
            'company_profile_id' => $this->company->id,
            'staff_no' => 'EMP-1', 'first_name' => 'A', 'last_name' => 'One',
            'department' => 'Ops', 'job_title' => 'Staff', 'job_category' => 'general',
            'payment_method' => 'cash', 'hire_date' => '2025-01-01', 'status' => 'active',
            'next_of_kin_name' => 'Jane One', 'next_of_kin_phone' => '0971112222', 'next_of_kin_relationship' => 'Spouse',
        ]);
        $e2 = Employee::create([
            'company_profile_id' => $this->company->id,
            'staff_no' => 'EMP-2', 'first_name' => 'B', 'last_name' => 'Two',
            'department' => 'Ops', 'job_title' => 'Staff', 'job_category' => 'general',
            'payment_method' => 'cash', 'hire_date' => '2025-01-01', 'status' => 'active',
        ]);
        EmployeeContract::create(['employee_id' => $e1->id, 'contract_type' => 'permanent', 'basic_salary' => 8000, 'start_date' => '2025-01-01', 'is_active' => true]);

        $r1 = LeaveRequest::create(['employee_id' => $e1->id, 'leave_type' => 'annual', 'start_date' => '2026-12-10', 'end_date' => '2026-12-14', 'days' => 3, 'is_paid' => true, 'status' => 'approved']);
        $r2 = LeaveRequest::create(['employee_id' => $e2->id, 'leave_type' => 'annual', 'start_date' => '2026-12-12', 'end_date' => '2026-12-16', 'days' => 3, 'is_paid' => true, 'status' => 'pending']);

        $overlaps = app(LeaveService::class)->overlappingDepartmentLeave($r2);
        $this->assertCount(1, $overlaps);
        $this->assertEquals($r1->id, $overlaps->first()->id);

        // Reconciliation page & CSV leading-zero hint
        $run = app(PayrollRunService::class)->createDraftRun('2026-12', '2026-12-28');
        $this->actingAs($this->admin)->get(route('accounting.reconciliation', $run))
            ->assertOk()
            ->assertSee('NAPSA')
            ->assertSee('NHIMA')
            ->assertSee('leading zeros');

        // Disciplinary log CRUD
        $this->actingAs($this->admin)->get(route('disciplinary.index'))->assertOk()->assertSee('Disciplinary');
        $this->actingAs($this->admin)->post(route('disciplinary.store'), [
            'employee_id' => $e1->id,
            'incident_date' => '2026-12-20',
            'action_type' => 'written_warning',
            'summary' => 'Late attendance',
            'unpaid_suspension_days' => 0,
        ])->assertRedirect();
        $this->assertEquals(1, DisciplinaryRecord::count());
    }
}
