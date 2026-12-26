<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\PayrollItem;
use App\Models\PayrollRun;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DraftRunSyncTest extends TestCase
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

    private function draftRun(string $period): PayrollRun
    {
        $this->actingAs($this->admin)->post('/payroll', ['period' => $period])->assertRedirect()->assertSessionHasNoErrors();

        return PayrollRun::where('period', $period)->firstOrFail();
    }

    private function itemFor(PayrollRun $run, Employee $employee): ?PayrollItem
    {
        return PayrollItem::where('payroll_run_id', $run->id)->where('employee_id', $employee->id)->first();
    }

    private function employee(): Employee
    {
        return $this->employeeUser->employee;
    }

    public function test_salary_change_updates_the_draft_but_not_an_approved_run(): void
    {
        $approved = $this->draftRun('2027-01');
        $this->actingAs($this->admin)->post(route('payroll.approve', $approved))->assertSessionHasNoErrors();
        $this->assertSame('approved', $approved->fresh()->status);
        $lockedGross = (float) $this->itemFor($approved, $this->employee())->gross_pay;

        $draft = $this->draftRun('2027-02');
        $before = (float) $this->itemFor($draft, $this->employee())->basic_salary;

        $this->actingAs($this->hr);
        $this->employee()->activeContract->update(['basic_salary' => $before + 1000]);

        $item = $this->itemFor($draft, $this->employee());
        $this->assertEquals($before + 1000, (float) $item->basic_salary);
        $this->assertEquals((float) $item->gross_pay, (float) $draft->fresh()->items()->where('employee_id', $this->employee()->id)->value('gross_pay'));
        $this->assertEquals($lockedGross, (float) $this->itemFor($approved, $this->employee())->gross_pay);

        // An automatic refresh does not make HR a preparer of the run.
        $this->assertNotSame($this->hr->id, $draft->fresh()->last_edited_by);
    }

    public function test_approved_unpaid_leave_in_the_period_flows_in_and_hand_entries_are_kept(): void
    {
        $run = $this->draftRun('2027-02');
        $item = $this->itemFor($run, $this->employee());

        // HR adds overtime and a one-off line, and one extra unpaid day, by hand.
        $this->actingAs($this->admin)->patch(route('payroll.items.update', $item), [
            'unpaid_leave_days' => 1, 'overtime_normal_hours' => 4, 'overtime_holiday_hours' => 0, 'bonus' => 500,
        ])->assertSessionHasNoErrors();

        LeaveRequest::create([
            'company_profile_id' => $this->admin->company_profile_id,
            'employee_id' => $this->employee()->id,
            'leave_type' => 'unpaid',
            'is_paid' => false,
            'start_date' => '2027-02-08',
            'end_date' => '2027-02-09',
            'days' => 2,
            'status' => 'approved',
        ]);

        $item = $this->itemFor($run, $this->employee())->fresh('lines');
        $this->assertEquals(3, (float) $item->unpaid_leave_days); // 2 leave days + 1 typed by hand
        $this->assertEquals(2, (float) $item->leave_unpaid_days);
        $this->assertEquals(4, (float) $item->overtime_normal_hours);
        $this->assertTrue($item->lines->contains('code', 'BONUS'));

        // Leave in another month changes nothing here.
        LeaveRequest::create([
            'company_profile_id' => $this->admin->company_profile_id,
            'employee_id' => $this->employee()->id,
            'leave_type' => 'unpaid',
            'is_paid' => false,
            'start_date' => '2027-03-08',
            'end_date' => '2027-03-09',
            'days' => 2,
            'status' => 'approved',
        ]);
        $this->assertEquals(3, (float) $this->itemFor($run, $this->employee())->unpaid_leave_days);
    }

    public function test_a_loan_approved_after_the_draft_is_deducted(): void
    {
        $run = $this->draftRun('2027-02');

        $this->actingAs($this->admin)->post(route('loans.store'), [
            'employee_id' => $this->employee()->id,
            'type' => 'salary_advance',
            'principal' => 3000,
            'months' => 2,
            'start_period' => '2027-02',
            'reason' => 'School fees',
            'consent_signed' => 1,
        ])->assertSessionHasNoErrors();

        $line = $this->itemFor($run, $this->employee())->lines()->where('code', 'like', 'LOAN%')->first();
        $this->assertNotNull($line);
        $this->assertEquals(1500, (float) $line->amount);
    }

    public function test_archived_employees_leave_the_draft_and_return_when_restored(): void
    {
        $run = $this->draftRun('2027-02');
        $this->assertNotNull($this->itemFor($run, $this->employee()));
        $count = $run->items()->count();

        $this->actingAs($this->admin)->patch(route('employees.archive', $this->employee()))->assertSessionHasNoErrors();
        $this->assertNull($this->itemFor($run, $this->employee()));
        $this->assertSame($count - 1, $run->fresh()->items()->count());

        $this->actingAs($this->admin)->patch(route('employees.archive', $this->employee()->fresh()))->assertSessionHasNoErrors();
        $this->assertNotNull($this->itemFor($run, $this->employee()));
    }
}
