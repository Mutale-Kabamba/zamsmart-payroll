<?php

namespace Tests\Feature;

use App\Models\EmployeeLoan;
use App\Models\PayrollRun;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LoansTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $hr;

    private User $employeeUser;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Mail::fake();
        Storage::fake('local');

        $this->admin = User::where('email', 'admin@zamsmart.co.zm')->firstOrFail();
        $this->hr = User::where('email', 'hr@zamsmart.co.zm')->firstOrFail();
        $this->employeeUser = User::where('email', 'mwansa@zamsmart.co.zm')->firstOrFail();
    }

    private function newLoan(User $by, array $overrides = []): EmployeeLoan
    {
        $this->actingAs($by)->post(route('loans.store'), array_merge([
            'employee_id' => $this->employeeUser->employee->id,
            'type' => 'salary_advance',
            'principal' => 3000,
            'months' => 2,
            'start_period' => '2026-12',
            'reason' => 'School fees',
            'consent_signed' => 1,
        ], $overrides))->assertRedirect()->assertSessionHasNoErrors();

        return EmployeeLoan::latest('id')->firstOrFail();
    }

    private function runPayroll(string $period): PayrollRun
    {
        $this->actingAs($this->admin)->post('/payroll', ['period' => $period])->assertRedirect();
        $run = PayrollRun::where('period', $period)->firstOrFail();
        $this->actingAs($this->admin)->post(route('payroll.approve', $run))->assertRedirect()->assertSessionHasNoErrors();

        return $run->fresh();
    }

    private function loanLine(PayrollRun $run, EmployeeLoan $loan)
    {
        return $run->items()->where('employee_id', $loan->employee_id)->firstOrFail()
            ->lines()->where('code', $loan->lineCode())->first();
    }

    public function test_loans_page_renders_for_admin_and_hr_but_not_employee(): void
    {
        $this->actingAs($this->admin)->get(route('loans.index'))->assertOk()->assertSee('Loans &amp; salary advances', false);
        $this->actingAs($this->hr)->get(route('loans.index'))->assertOk();
        $this->actingAs($this->employeeUser)->get(route('loans.index'))->assertStatus(403);
    }

    public function test_hr_request_waits_for_admin_approval_and_hr_cannot_approve(): void
    {
        $loan = $this->newLoan($this->hr);
        $this->assertSame('pending', $loan->status);
        $this->assertEquals(1500, $loan->instalment);

        $this->actingAs($this->hr)->post(route('loans.approve', $loan))->assertStatus(403);
        $this->assertSame('pending', $loan->fresh()->status);

        $this->actingAs($this->admin)->post(route('loans.approve', $loan))->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('active', $loan->fresh()->status);
        $this->assertSame($this->admin->id, $loan->fresh()->approved_by);
    }

    public function test_pending_loan_is_not_deducted(): void
    {
        $loan = $this->newLoan($this->hr);
        $this->actingAs($this->admin)->post('/payroll', ['period' => '2026-12']);
        $run = PayrollRun::where('period', '2026-12')->firstOrFail();

        $this->assertNull($this->loanLine($run, $loan));
    }

    public function test_loan_is_deducted_each_run_and_settles_at_zero(): void
    {
        $loan = $this->newLoan($this->admin);
        $this->assertSame('active', $loan->status);

        $december = $this->runPayroll('2026-12');
        $line = $this->loanLine($december, $loan);
        $this->assertNotNull($line);
        $this->assertEquals(1500, $line->amount);
        $this->assertEquals(1500, $loan->fresh()->balance);
        $this->assertSame(1, $loan->repayments()->where('type', 'payroll')->count());

        $january = $this->runPayroll('2027-01');
        $this->assertEquals(1500, $this->loanLine($january, $loan)->amount);
        $loan->refresh();
        $this->assertEquals(0, $loan->balance);
        $this->assertSame('settled', $loan->status);

        $february = $this->runPayroll('2027-02');
        $this->assertNull($this->loanLine($february, $loan), 'A settled loan must not be deducted again.');
    }

    public function test_last_instalment_is_capped_at_the_balance(): void
    {
        $loan = $this->newLoan($this->admin, ['principal' => 1000, 'months' => null, 'instalment' => 600]);

        $this->runPayroll('2026-12');
        $january = $this->runPayroll('2027-01');

        $this->assertEquals(400, $this->loanLine($january, $loan)->amount);
        $this->assertSame('settled', $loan->fresh()->status);
    }

    public function test_loan_starting_later_is_skipped_until_its_start_month(): void
    {
        $loan = $this->newLoan($this->admin, ['start_period' => '2027-01']);

        $december = $this->runPayroll('2026-12');
        $this->assertNull($this->loanLine($december, $loan));
    }

    public function test_early_payoff_settles_the_loan(): void
    {
        $loan = $this->newLoan($this->admin);

        $this->actingAs($this->hr)->post(route('loans.payoff', $loan), ['amount' => 1000, 'note' => 'Cash'])->assertSessionHasNoErrors();
        $this->assertEquals(2000, $loan->fresh()->balance);

        $this->actingAs($this->hr)->post(route('loans.payoff', $loan), ['amount' => 5000])->assertSessionHasErrors('loan');
        $this->actingAs($this->hr)->post(route('loans.payoff', $loan), ['amount' => 2000])->assertSessionHasNoErrors();
        $this->assertSame('settled', $loan->fresh()->status);
    }

    public function test_admin_can_decline_with_a_reason(): void
    {
        $loan = $this->newLoan($this->hr);

        $this->actingAs($this->admin)->post(route('loans.reject', $loan), [])->assertSessionHasErrors('note');
        $this->actingAs($this->admin)->post(route('loans.reject', $loan), ['note' => 'Budget'])->assertSessionHasNoErrors();

        $this->assertSame('rejected', $loan->fresh()->status);
        $this->assertSame('Budget', $loan->fresh()->decision_note);
    }

    public function test_employee_can_request_an_advance_from_the_portal(): void
    {
        $this->actingAs($this->employeeUser)->post(route('portal.advances.store'), [
            'principal' => 900, 'months' => 3, 'reason' => 'Medical bill',
        ])->assertSessionHasErrors('consent_signed');

        $this->actingAs($this->employeeUser)->post(route('portal.advances.store'), [
            'principal' => 900, 'months' => 3, 'reason' => 'Medical bill', 'consent_signed' => 1,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $loan = EmployeeLoan::latest('id')->firstOrFail();
        $this->assertSame('pending', $loan->status);
        $this->assertSame($this->employeeUser->employee->id, $loan->employee_id);
        $this->assertEquals(300, $loan->instalment);
        $this->assertTrue($loan->consent_signed);

        // Only one pending request at a time.
        $this->actingAs($this->employeeUser)->post(route('portal.advances.store'), [
            'principal' => 100, 'months' => 1, 'reason' => 'Again', 'consent_signed' => 1,
        ])->assertSessionHasErrors('advance');

        $this->actingAs($this->employeeUser)->get(route('portal.requests'))->assertOk()->assertSee('Medical bill', false)->assertSee('My loans', false);
    }

    public function test_staff_cannot_create_a_loan_for_another_companys_employee(): void
    {
        $otherCompany = \App\Models\CompanyProfile::where('id', '!=', $this->admin->company_profile_id)->firstOrFail();
        $otherEmployee = $this->employeeUser->employee->replicate();
        $otherEmployee->forceFill(['company_profile_id' => $otherCompany->id, 'staff_no' => 'KV-001', 'user_id' => null])->saveQuietly();

        $this->actingAs($this->admin)->post(route('loans.store'), [
            'employee_id' => $otherEmployee->id, 'type' => 'loan', 'principal' => 100, 'months' => 1, 'start_period' => '2026-12',
        ])->assertSessionHasErrors('employee_id');
    }
}
