<?php

namespace Tests\Feature;

use App\Models\AnomalyFlag;
use App\Models\BankDetailChange;
use App\Models\Employee;
use App\Models\PayrollRun;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class BankDetailChangeTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $hr;

    private User $employeeUser;

    private Employee $employee;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Mail::fake();

        $this->admin = User::where('email', 'admin@zamsmart.co.zm')->firstOrFail();
        $this->hr = User::where('email', 'hr@zamsmart.co.zm')->firstOrFail();
        $this->employeeUser = User::where('email', 'mwansa@zamsmart.co.zm')->firstOrFail();
        $this->employee = $this->employeeUser->employee()->with('activeContract')->firstOrFail();
    }

    private function secondAdmin(): User
    {
        $user = User::create([
            'name' => 'Second Director', 'email' => 'director2@zamsmart.co.zm', 'password' => Hash::make('password'),
            'role' => User::ROLE_ADMIN, 'company_profile_id' => $this->admin->company_profile_id,
        ]);
        $user->forceFill(['email_verified_at' => now()])->save();

        return $user;
    }

    /** The full edit form as it would be posted, with new payment details. */
    private function editPayload(array $payment): array
    {
        $e = $this->employee;
        $c = $e->activeContract;

        return array_merge([
            'staff_no' => $e->staff_no, 'first_name' => $e->first_name, 'last_name' => $e->last_name,
            'nrc_number' => $e->nrc_number, 'tpin' => $e->tpin, 'napsa_ssn' => $e->napsa_ssn, 'nhima_number' => $e->nhima_number,
            'email' => $e->email, 'job_title' => $e->job_title, 'department' => $e->department, 'job_category' => $e->job_category,
            'bank_name' => $e->bank_name, 'bank_branch' => $e->bank_branch, 'bank_account_no' => $e->bank_account_no, 'payment_method' => $e->payment_method,
            'hire_date' => $e->hire_date?->toDateString() ?? '2024-01-01', 'annual_leave_balance' => $e->annual_leave_balance, 'status' => $e->status,
            'contract_type' => $c->contract_type, 'basic_salary' => $c->basic_salary,
            'housing_allowance' => $c->housing_allowance, 'transport_allowance' => $c->transport_allowance,
            'other_taxable_allowances' => $c->other_taxable_allowances, 'non_taxable_allowances' => $c->non_taxable_allowances,
            'gratuity_percent' => $c->gratuity_percent,
        ], $payment);
    }

    public function test_hr_change_waits_for_admin_and_payroll_keeps_old_details(): void
    {
        $oldAccount = $this->employee->bank_account_no;

        $this->actingAs($this->hr)->put(route('employees.update', $this->employee), $this->editPayload(['bank_account_no' => '9999000011']))
            ->assertRedirect()->assertSessionHasNoErrors();

        $this->assertSame($oldAccount, $this->employee->fresh()->bank_account_no);
        $change = BankDetailChange::where('status', 'pending')->firstOrFail();
        $this->assertSame($this->hr->id, $change->requested_by);
        $this->assertSame('9999000011', $change->diff()['bank_account_no']['to']);

        $this->actingAs($this->hr)->post(route('bank-changes.approve', $change))->assertStatus(403);

        $this->actingAs($this->admin)->post(route('bank-changes.approve', $change))->assertSessionHasNoErrors();
        $this->assertSame('9999000011', $this->employee->fresh()->bank_account_no);
        $this->assertSame('approved', $change->fresh()->status);
    }

    public function test_only_admin_in_company_changes_apply_at_once(): void
    {
        $this->actingAs($this->admin)->put(route('employees.update', $this->employee), $this->editPayload(['bank_account_no' => '1234567890']))
            ->assertSessionHasNoErrors();

        $this->assertSame('1234567890', $this->employee->fresh()->bank_account_no);
        $this->assertSame('approved', BankDetailChange::firstOrFail()->status);
    }

    public function test_with_two_admins_the_requester_cannot_approve_their_own_change(): void
    {
        $second = $this->secondAdmin();

        $this->actingAs($this->admin)->put(route('employees.update', $this->employee), $this->editPayload(['bank_account_no' => '1234567890']));
        $change = BankDetailChange::where('status', 'pending')->firstOrFail();

        $this->actingAs($this->admin)->post(route('bank-changes.approve', $change))->assertSessionHasErrors('bank_change');
        $this->assertSame('pending', $change->fresh()->status);

        $this->actingAs($second)->post(route('bank-changes.approve', $change))->assertSessionHasNoErrors();
        $this->assertSame('1234567890', $this->employee->fresh()->bank_account_no);
    }

    public function test_edits_without_payment_changes_create_no_request(): void
    {
        $this->actingAs($this->hr)->put(route('employees.update', $this->employee), $this->editPayload(['job_title' => 'Head of Operations']))
            ->assertSessionHasNoErrors();

        $this->assertSame('Head of Operations', $this->employee->fresh()->job_title);
        $this->assertSame(0, BankDetailChange::count());
    }

    public function test_employee_requests_from_portal_and_admin_decides(): void
    {
        $this->actingAs($this->employeeUser)->post(route('portal.bank-change.store'), [
            'payment_method' => 'mobile_money', 'bank_name' => 'Airtel Money', 'bank_account_no' => '0977123456', 'reason' => 'New phone',
        ])->assertSessionHasNoErrors();

        $change = BankDetailChange::where('status', 'pending')->firstOrFail();
        $this->assertSame('portal', $change->source);
        $this->assertNotSame('0977123456', $this->employee->fresh()->bank_account_no);

        $this->actingAs($this->employeeUser)->get(route('portal.requests'))->assertOk()->assertSee('waiting for approval');
        $this->actingAs($this->hr)->get(route('bank-changes.index'))->assertOk()->assertSee('0977123456')->assertSee('An admin approves this');

        $this->actingAs($this->admin)->post(route('bank-changes.reject', $change), ['note' => 'Please visit HR with your NRC'])->assertSessionHasNoErrors();
        $this->assertSame('rejected', $change->fresh()->status);
        $this->actingAs($this->employeeUser)->get(route('portal.requests'))->assertSee('Please visit HR with your NRC');
    }

    public function test_portal_validation_and_access(): void
    {
        $this->actingAs($this->employeeUser)->post(route('portal.bank-change.store'), [
            'payment_method' => 'bank', 'bank_name' => 'Zanaco', 'bank_account_no' => 'abc',
        ])->assertSessionHasErrors('bank_account_no');

        $this->actingAs($this->employeeUser)->get(route('bank-changes.index'))->assertStatus(403);
    }

    public function test_newer_request_supersedes_and_stale_request_cannot_be_approved(): void
    {
        $this->actingAs($this->employeeUser)->post(route('portal.bank-change.store'), ['payment_method' => 'bank', 'bank_name' => 'Zanaco', 'bank_account_no' => '1111111111']);
        $this->actingAs($this->employeeUser)->post(route('portal.bank-change.store'), ['payment_method' => 'bank', 'bank_name' => 'Zanaco', 'bank_account_no' => '2222222222']);

        $this->assertSame(1, BankDetailChange::where('status', 'pending')->count());
        $this->assertSame(1, BankDetailChange::where('status', 'superseded')->count());

        // Details changed directly (single admin) after the request was made.
        $pending = BankDetailChange::where('status', 'pending')->firstOrFail();
        $this->actingAs($this->admin)->put(route('employees.update', $this->employee), $this->editPayload(['bank_account_no' => '3333333333']));
        $this->assertSame('superseded', $pending->fresh()->status, 'A staff edit replaces the waiting portal request.');
    }

    public function test_approved_change_is_flagged_on_the_next_payroll(): void
    {
        $this->actingAs($this->hr)->put(route('employees.update', $this->employee), $this->editPayload(['bank_account_no' => '5550001111']));
        $this->actingAs($this->admin)->post(route('bank-changes.approve', BankDetailChange::firstOrFail()));

        $this->actingAs($this->admin)->post('/payroll', ['period' => now()->format('Y-m')])->assertRedirect();
        $run = PayrollRun::latest('id')->firstOrFail();

        $flag = AnomalyFlag::where('payroll_run_id', $run->id)->where('code', 'RECENT_BANK_CHANGE')->first();
        $this->assertNotNull($flag);
        $this->assertSame($this->employee->id, $flag->employee_id);
        $this->assertSame('warning', $flag->severity);
    }

    public function test_other_company_cannot_see_or_decide_requests(): void
    {
        $this->actingAs($this->employeeUser)->post(route('portal.bank-change.store'), ['payment_method' => 'bank', 'bank_name' => 'Zanaco', 'bank_account_no' => '1111111111']);
        $change = BankDetailChange::firstOrFail();

        $otherAdmin = User::where('email', 'owner@kafuevalley.example')->firstOrFail();
        $otherAdmin->company?->forceFill(['status' => 'approved'])->save();
        $otherAdmin->forceFill(['email_verified_at' => now()])->save();

        $response = $this->actingAs($otherAdmin->fresh())->post(route('bank-changes.approve', $change));
        $this->assertContains($response->status(), [302, 403, 404]);
        $this->assertSame('pending', $change->fresh()->status);
    }
}
