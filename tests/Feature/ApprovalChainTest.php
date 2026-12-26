<?php

namespace Tests\Feature;

use App\Models\ApprovalPolicy;
use App\Models\ApprovalRequest;
use App\Models\CompanyProfile;
use App\Models\Employee;
use App\Models\EmployeeLoan;
use App\Models\LeaveRequest;
use App\Models\PayrollRun;
use App\Models\User;
use App\Services\ApprovalService;
use App\Services\PlanGateService;
use App\Support\Tenant;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ApprovalChainTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $hr;

    private User $manager;

    private Employee $member;

    private User $memberUser;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Mail::fake();
        Storage::fake('local');

        $this->admin = User::where('email', 'admin@zamsmart.co.zm')->firstOrFail();
        $this->hr = User::where('email', 'hr@zamsmart.co.zm')->firstOrFail();
        $this->manager = User::where('email', 'mwansa@zamsmart.co.zm')->firstOrFail();

        // Chileshe gets a portal login and reports to Mwansa.
        $this->member = Employee::withoutGlobalScopes()->where('email', 'chileshe@zamsmart.co.zm')->firstOrFail();
        $this->memberUser = User::create([
            'name' => 'Chileshe',
            'email' => 'chileshe@zamsmart.co.zm',
            'password' => 'password',
            'role' => User::ROLE_EMPLOYEE,
            'company_profile_id' => $this->admin->company_profile_id,
        ]);
        $this->memberUser->forceFill(['email_verified_at' => now()])->save();
        $this->member->forceFill(['user_id' => $this->memberUser->id, 'reports_to_employee_id' => $this->manager->employee->id])->save();
    }

    private function service(): ApprovalService
    {
        return app(ApprovalService::class);
    }

    private function company(): CompanyProfile
    {
        return $this->admin->company;
    }

    private function applyPreset(string $preset): void
    {
        $this->actingAs($this->admin)->post(route('settings.approvals.presets.store'), ['preset' => $preset])
            ->assertRedirect()->assertSessionHasNoErrors();
    }

    private function askLeave(User $user): LeaveRequest
    {
        $this->actingAs($user)->post(route('portal.leave.store'), [
            'leave_type' => 'annual', 'start_date' => '2027-01-11', 'end_date' => '2027-01-12',
        ])->assertSessionHasNoErrors();

        return LeaveRequest::withoutGlobalScopes()->latest('id')->firstOrFail();
    }

    private function requestFor($subject): ApprovalRequest
    {
        Tenant::set($this->company());

        return $this->service()->latestFor($subject->fresh());
    }

    public function test_without_a_chain_the_defaults_match_the_old_rules(): void
    {
        Tenant::set($this->company());
        $this->assertSame('staff', $this->service()->chain('leave', $this->company())['steps'][0]['approver']);
        foreach (['payroll_run', 'loan', 'bank_change', 'contractor_payment'] as $type) {
            $chain = $this->service()->chain($type, $this->company());
            $this->assertCount(1, $chain['steps']);
            $this->assertSame('admin', $chain['steps'][0]['approver']);
            $this->assertFalse($chain['configured']);
        }
    }

    public function test_settings_page_and_presets(): void
    {
        $this->actingAs($this->admin)->get(route('settings.approvals.index'))->assertOk()->assertSee('Medium company');
        $this->actingAs($this->hr)->get(route('settings.approvals.index'))->assertOk();
        $this->actingAs($this->hr)->post(route('settings.approvals.presets.store'), ['preset' => 'medium'])->assertStatus(403);

        $this->applyPreset('medium');
        Tenant::set($this->company());
        $this->assertSame(5, ApprovalPolicy::count());
        $loan = $this->service()->chain('loan', $this->company());
        $this->assertSame(['line_manager', 'hr', 'admin'], array_column($loan['steps'], 'approver'));
        $this->assertEquals(10000, $loan['steps'][2]['min_amount']);
    }

    public function test_amount_limit_skips_or_adds_the_admin_step(): void
    {
        $this->applyPreset('medium');
        Tenant::set($this->company());

        $small = $this->service()->resolveSteps('loan', 5000, $this->company());
        $large = $this->service()->resolveSteps('loan', 20000, $this->company());

        $this->assertSame(['line_manager', 'hr'], array_column($small, 'approver'));
        $this->assertSame(['line_manager', 'hr', 'admin'], array_column($large, 'approver'));
    }

    public function test_line_manager_approves_in_the_portal_then_hr_finishes(): void
    {
        $this->applyPreset('medium');
        $leave = $this->askLeave($this->memberUser);
        $request = $this->requestFor($leave);

        $this->assertSame('pending', $leave->fresh()->status);
        $this->assertSame(1, $request->current_step);

        // HR is not the line manager, so cannot take step 1.
        $this->actingAs($this->hr)->post(route('approvals.decide', $request), ['decision' => 'approve'])->assertStatus(403);

        $this->actingAs($this->manager)->get(route('portal.approvals'))->assertOk()->assertSee('Chileshe');
        $this->actingAs($this->manager)->post(route('approvals.decide', $request), ['decision' => 'approve'])->assertSessionHasNoErrors();
        $this->assertSame(2, $request->fresh()->current_step);
        $this->assertSame('pending', $leave->fresh()->status);

        $this->actingAs($this->hr)->post(route('approvals.decide', $request), ['decision' => 'approve'])->assertSessionHasNoErrors();
        $this->assertSame('approved', $leave->fresh()->status);
        $this->assertSame('approved', $request->fresh()->status);
        $this->assertSame(2, $request->actions()->where('decision', 'approved')->count());
    }

    public function test_line_manager_step_is_skipped_when_there_is_no_manager(): void
    {
        $this->applyPreset('medium');
        $leave = $this->askLeave($this->manager); // Mwansa reports to no one
        $request = $this->requestFor($leave);

        $this->assertSame(2, $request->current_step);
        $this->assertSame(1, $request->actions()->where('decision', 'skipped')->count());

        $this->actingAs($this->hr)->post(route('approvals.decide', $request), ['decision' => 'approve'])->assertSessionHasNoErrors();
        $this->assertSame('approved', $leave->fresh()->status);
    }

    public function test_employees_who_manage_no_one_cannot_open_portal_approvals(): void
    {
        $this->actingAs($this->memberUser)->get(route('portal.approvals'))->assertStatus(403);
    }

    public function test_rejecting_at_step_two_needs_a_note_and_rejects_the_loan(): void
    {
        $this->actingAs($this->admin)->put(route('settings.approvals.update', 'loan'), [
            'steps' => [
                ['label' => 'HR check', 'approver' => 'hr'],
                ['label' => 'Admin approval', 'approver' => 'admin'],
            ],
            'block_self_approval' => 0,
        ])->assertSessionHasNoErrors();

        $this->actingAs($this->hr)->post(route('loans.store'), [
            'employee_id' => $this->member->id,
            'type' => 'salary_advance',
            'principal' => 3000,
            'months' => 2,
            'start_period' => '2027-01',
            'reason' => 'School fees',
            'consent_signed' => 1,
        ])->assertSessionHasNoErrors();
        $loan = EmployeeLoan::withoutGlobalScopes()->latest('id')->firstOrFail();
        $request = $this->requestFor($loan);

        // HR's own step was taken when they recorded it; the Admin step is left.
        $this->assertSame('pending', $loan->fresh()->status);
        $this->assertSame(2, $request->current_step);

        $this->actingAs($this->admin)->post(route('approvals.decide', $request), ['decision' => 'reject'])->assertSessionHasErrors('note');
        $this->actingAs($this->admin)->post(route('approvals.decide', $request), ['decision' => 'reject', 'note' => 'Too soon after the last one'])
            ->assertSessionHasNoErrors();

        $this->assertSame('rejected', $loan->fresh()->status);
        $this->assertSame('rejected', $request->fresh()->status);
    }

    public function test_payroll_submit_withdraw_and_approve(): void
    {
        $this->applyPreset('medium');
        $this->actingAs($this->admin)->post('/payroll', ['period' => '2027-01'])->assertRedirect();
        $run = PayrollRun::where('period', '2027-01')->firstOrFail();

        $this->actingAs($this->hr)->post(route('payroll.submit', $run))->assertSessionHasNoErrors();
        $request = $this->requestFor($run);
        $this->assertSame('pending', $request->status);

        $this->actingAs($this->hr)->post(route('payroll.withdraw', $run))->assertSessionHasNoErrors();
        $this->assertSame('withdrawn', $request->fresh()->status);
        $this->assertSame('draft', $run->fresh()->status);

        $this->actingAs($this->hr)->post(route('payroll.submit', $run))->assertSessionHasNoErrors();
        $request = $this->requestFor($run);
        $this->actingAs($this->hr)->post(route('payroll.approve', $run))->assertSessionHasNoErrors();
        $this->assertSame(2, $request->fresh()->current_step);
        $this->assertSame('draft', $run->fresh()->status);

        $this->actingAs($this->admin)->post(route('payroll.approve', $run))->assertSessionHasNoErrors();
        $this->assertSame('approved', $run->fresh()->status);
        $this->assertSame('approved', $request->fresh()->status);
    }

    public function test_plan_limits_trim_the_chain_but_keep_the_final_step(): void
    {
        $this->applyPreset('medium');
        $this->mock(PlanGateService::class, fn ($mock) => $mock->shouldReceive('hasFeature')->andReturn(false));
        Tenant::set($this->company());

        $this->assertSame(1, $this->service()->limits($this->company())['max_steps']);
        $steps = $this->service()->resolveSteps('payroll_run', 1000, $this->company());
        $this->assertSame(['admin'], array_column($steps, 'approver'));

        // Line manager steps are dropped without the feature.
        $leave = $this->service()->resolveSteps('leave', null, $this->company());
        $this->assertSame(['hr'], array_column($leave, 'approver'));
    }

    public function test_another_employers_request_is_not_found(): void
    {
        $other = CompanyProfile::where('id', '!=', $this->admin->company_profile_id)->firstOrFail();
        $foreign = ApprovalRequest::withoutGlobalScopes()->create([
            'company_profile_id' => $other->id,
            'subject_type' => LeaveRequest::class,
            'subject_id' => 999999,
            'type' => 'leave',
            'requested_by' => $this->admin->id,
            'block_self_approval' => false,
            'steps' => [['label' => 'HR', 'approver' => 'hr', 'user_ids' => [], 'min_amount' => null]],
            'current_step' => 1,
            'status' => 'pending',
        ]);

        $this->actingAs($this->admin)->post(route('approvals.decide', $foreign), ['decision' => 'approve'])->assertNotFound();
    }
}
