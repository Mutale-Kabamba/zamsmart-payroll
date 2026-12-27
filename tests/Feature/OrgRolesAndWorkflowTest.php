<?php

namespace Tests\Feature;

use App\Models\ApprovalRequest;
use App\Models\CompanyMembership;
use App\Models\CompanyProfile;
use App\Models\CompanySubscription;
use App\Models\LeaveRequest;
use App\Models\OrgRole;
use App\Models\User;
use App\Services\ApprovalService;
use App\Support\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrgRolesAndWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private CompanyProfile $company;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->company = CompanyProfile::create([
            'name' => 'Workflow Org Ltd',
            'status' => CompanyProfile::STATUS_APPROVED,
            'pay_day' => 28,
            'wcfcb_rate' => 0.015,
            'sdl_applicable' => true,
        ]);

        // Starter plan — verifies ALL plans get custom roles & 4-stage workflows
        CompanySubscription::create([
            'company_profile_id' => $this->company->id,
            'plan_slug' => 'starter',
            'billing_cycle' => 'monthly',
            'status' => 'active',
        ]);

        Tenant::set($this->company);

        $this->admin = User::create([
            'name' => 'Director Admin',
            'email' => 'admin@workflow.test',
            'password' => bcrypt('password'),
            'role' => User::ROLE_ADMIN,
            'company_profile_id' => $this->company->id,
        ]);
        $this->admin->forceFill(['email_verified_at' => now()])->save();

        CompanyMembership::firstOrCreate(
            ['company_profile_id' => $this->company->id, 'user_id' => $this->admin->id],
            ['role' => User::ROLE_ADMIN]
        );
    }

    public function test_starter_plan_gets_all_built_in_roles_custom_role_crud_and_4_stage_limits(): void
    {
        $limits = app(ApprovalService::class)->limits($this->company);
        $this->assertSame(4, $limits['max_steps']);
        $this->assertTrue($limits['line_manager']);
        $this->assertTrue($limits['thresholds']);
        $this->assertTrue($limits['named']);

        $this->actingAs($this->admin)
            ->get(route('settings.approvals.index'))
            ->assertOk()
            ->assertSee('Workflow Stage', false)
            ->assertSee('Custom Org Role', false);

        $this->actingAs($this->admin)
            ->get(route('settings.roles.index'))
            ->assertOk()
            ->assertSee('HR Manager', false)
            ->assertSee('Payroll / Finance Officer', false)
            ->assertSee('Approver / Executive', false)
            ->assertSee('Viewer / Auditor (Read-only)', false);

        // Create custom org role
        $this->actingAs($this->admin)
            ->post(route('settings.roles.store'), [
                'name' => 'Finance Checker',
                'description' => 'Verifies payroll before MD sign-off',
                'permissions' => ['payroll.view', 'reports.view', 'audit.view'],
            ])
            ->assertRedirect();

        $custom = OrgRole::where('slug', 'finance-checker')->firstOrFail();
        $this->assertFalse($custom->is_system);
        $this->assertTrue($custom->hasPermission('payroll.view'));
        $this->assertFalse($custom->hasPermission('payroll.approve'));

        // Clone a built-in role
        $hrRole = OrgRole::where('slug', 'hr_manager')->firstOrFail();
        $this->actingAs($this->admin)
            ->post(route('settings.roles.clone', $hrRole), ['name' => 'Branch HR Officer'])
            ->assertRedirect();

        $this->assertDatabaseHas('org_roles', ['name' => 'Branch HR Officer', 'is_system' => false]);
    }

    public function test_role_permissions_and_viewer_read_only_enforcement(): void
    {
        $hrLegacy = User::create([
            'name' => 'Combined HR',
            'email' => 'hr@workflow.test',
            'password' => bcrypt('password'),
            'role' => User::ROLE_HR,
            'company_profile_id' => $this->company->id,
        ]);
        $viewer = User::create([
            'name' => 'External Auditor',
            'email' => 'auditor@workflow.test',
            'password' => bcrypt('password'),
            'role' => User::ROLE_VIEWER,
            'company_profile_id' => $this->company->id,
        ]);

        // Legacy HR inherits HR Manager + Payroll Officer (backward compatible)
        $this->assertTrue($hrLegacy->hasOrgPermission('employees.manage'));
        $this->assertTrue($hrLegacy->hasOrgPermission('payroll.prepare'));
        $this->assertFalse($hrLegacy->hasOrgPermission('payroll.approve'));

        // Viewer is strictly read-only
        $this->assertTrue($viewer->isEmployerStaff());
        $this->assertTrue($viewer->hasOrgPermission('payroll.view'));
        $this->assertTrue($viewer->hasOrgPermission('audit.view'));
        $this->assertFalse($viewer->hasOrgPermission('employees.manage'));
        $this->assertFalse($viewer->hasOrgPermission('payroll.prepare'));
        $this->assertFalse($viewer->hasOrgPermission('payroll.approve'));
    }

    public function test_send_back_returns_request_to_prepare_step_without_rejecting(): void
    {
        $preparer = User::create([
            'name' => 'Payroll Officer',
            'email' => 'po@workflow.test',
            'password' => bcrypt('password'),
            'role' => User::ROLE_PAYROLL_OFFICER,
            'company_profile_id' => $this->company->id,
        ]);
        CompanyMembership::firstOrCreate(
            ['company_profile_id' => $this->company->id, 'user_id' => $preparer->id],
            ['role' => User::ROLE_PAYROLL_OFFICER]
        );

        $employee = \App\Models\Employee::create([
            'company_profile_id' => $this->company->id,
            'staff_no' => 'EMP-WF-1',
            'first_name' => 'Jane',
            'last_name' => 'Zulu',
            'job_title' => 'Staff',
            'hire_date' => '2026-01-01',
            'status' => 'active',
        ]);

        $leave = LeaveRequest::create([
            'company_profile_id' => $this->company->id,
            'employee_id' => $employee->id,
            'leave_type' => 'annual',
            'start_date' => '2026-12-28',
            'end_date' => '2026-12-29',
            'days' => 2,
            'status' => 'pending',
        ]);

        $approval = ApprovalRequest::create([
            'company_profile_id' => $this->company->id,
            'type' => 'leave',
            'subject_type' => LeaveRequest::class,
            'subject_id' => $leave->id,
            'about_employee_id' => $employee->id,
            'requested_by' => $preparer->id,
            'status' => 'pending',
            'current_step' => 2,
            'block_self_approval' => false,
            'steps' => [
                ['label' => 'Prepare', 'stage' => 'prepare', 'approver' => 'payroll_officer', 'user_ids' => [], 'min_amount' => null],
                ['label' => 'Approve', 'stage' => 'approve', 'approver' => 'admin', 'user_ids' => [], 'min_amount' => null],
            ],
        ]);

        $msg = app(ApprovalService::class)->decide($leave, $this->admin, 'send_back', 'Please double check dates.');
        $approval->refresh();

        $this->assertStringContainsString('Sent back to step 1', $msg);
        $this->assertSame('pending', $approval->status);
        $this->assertSame(1, $approval->current_step);
        $this->assertDatabaseHas('approval_actions', [
            'approval_request_id' => $approval->id,
            'decision' => 'sent_back',
            'note' => 'Please double check dates.',
        ]);
    }
}
