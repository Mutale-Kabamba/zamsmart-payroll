<?php

namespace Tests\Feature;

use App\Models\LeaveLedgerEntry;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\PayrollRun;
use App\Models\User;
use App\Support\LeaveCalendar;
use Carbon\Carbon;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LeaveTest extends TestCase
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
        Carbon::setTestNow('2026-12-01 09:00:00');

        $this->admin = User::where('email', 'admin@zamsmart.co.zm')->firstOrFail();
        $this->hr = User::where('email', 'hr@zamsmart.co.zm')->firstOrFail();
        $this->employeeUser = User::where('email', 'mwansa@zamsmart.co.zm')->firstOrFail();
        LeaveRequest::query()->delete(); // seeded demo requests
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function ask(array $data)
    {
        return $this->actingAs($this->employeeUser)->post(route('portal.leave.store'), $data);
    }

    public function test_calendar_knows_zambian_holidays(): void
    {
        $this->assertSame('2026-04-05', LeaveCalendar::easterSunday(2026)->toDateString());
        $holidays = LeaveCalendar::holidays(2026);

        $this->assertArrayHasKey('2026-04-03', $holidays); // Good Friday
        $this->assertArrayHasKey('2026-04-06', $holidays); // Easter Monday
        $this->assertArrayHasKey('2026-07-06', $holidays); // Heroes' Day, 1st Monday of July
        $this->assertArrayHasKey('2026-07-07', $holidays); // Unity Day
        $this->assertArrayHasKey('2026-08-03', $holidays); // Farmers' Day
        $this->assertArrayHasKey('2026-03-09', $holidays, "Women's Day (Sunday 8 March) is observed on Monday.");
        $this->assertArrayNotHasKey('2026-03-08', $holidays);
    }

    public function test_days_skip_weekends_and_holidays(): void
    {
        // Mon 21 Dec – Fri 1 Jan 2027: 10 weekdays, less Christmas (Fri 25) and New Year (Fri 1 Jan) = 8.
        $this->assertSame(8.0, LeaveCalendar::workingDays(Carbon::parse('2026-12-21'), Carbon::parse('2027-01-01')));
        $this->assertSame(0.0, LeaveCalendar::workingDays(Carbon::parse('2026-12-26'), Carbon::parse('2026-12-27')));
        $this->assertSame(0.5, LeaveCalendar::workingDays(Carbon::parse('2026-12-22'), Carbon::parse('2026-12-22'), true));
    }

    public function test_employee_request_is_counted_by_the_server_not_the_browser(): void
    {
        $this->ask(['leave_type' => 'annual', 'start_date' => '2026-12-21', 'end_date' => '2026-12-31', 'days' => 1])->assertSessionHasNoErrors();

        $leave = LeaveRequest::firstOrFail();
        $this->assertSame(8.0, $leave->days); // 9 weekdays less Christmas
        $this->assertTrue($leave->is_paid);
        $this->assertSame('pending', $leave->status);
    }

    public function test_weekend_only_and_overlapping_requests_are_refused(): void
    {
        $this->ask(['leave_type' => 'annual', 'start_date' => '2026-12-26', 'end_date' => '2026-12-27'])->assertSessionHasErrors('leave');

        $this->ask(['leave_type' => 'annual', 'start_date' => '2026-12-14', 'end_date' => '2026-12-16'])->assertSessionHasNoErrors();
        $this->ask(['leave_type' => 'sick', 'start_date' => '2026-12-16', 'end_date' => '2026-12-17'])->assertSessionHasErrors('leave');
    }

    public function test_balance_is_enforced_including_waiting_requests(): void
    {
        $employee = $this->employeeUser->employee;
        $employee->forceFill(['annual_leave_balance' => 5])->save();

        $this->ask(['leave_type' => 'annual', 'start_date' => '2026-12-07', 'end_date' => '2026-12-11'])->assertSessionHasNoErrors(); // 5 days
        $this->ask(['leave_type' => 'annual', 'start_date' => '2026-12-14', 'end_date' => '2026-12-14'])
            ->assertSessionHasErrors(['leave' => 'Not enough annual leave: 1 day needed, 0 available.']);

        // Paternity: 5 days a year.
        $this->ask(['leave_type' => 'paternity', 'start_date' => '2026-12-14', 'end_date' => '2026-12-21'])->assertSessionHasErrors('leave');

        // Unpaid leave has no limit.
        $this->ask(['leave_type' => 'unpaid', 'start_date' => '2026-12-14', 'end_date' => '2026-12-18'])->assertSessionHasNoErrors();
    }

    public function test_approval_takes_days_from_balance_and_writes_the_ledger(): void
    {
        $employee = $this->employeeUser->employee;
        $employee->forceFill(['annual_leave_balance' => 10])->save();
        $this->ask(['leave_type' => 'annual', 'start_date' => '2026-12-14', 'end_date' => '2026-12-16']);
        $leave = LeaveRequest::firstOrFail();

        $this->actingAs($this->hr)->post(route('leave.decide', $leave), ['status' => 'approved'])->assertSessionHasNoErrors();

        $this->assertEquals(7, $employee->fresh()->annual_leave_balance);
        $entry = LeaveLedgerEntry::where('leave_request_id', $leave->id)->firstOrFail();
        $this->assertSame('taken', $entry->entry_type);
        $this->assertEquals(-3, $entry->days);
        $this->assertEquals(7, $entry->balance_after);

        // Cancel before it starts: days come back.
        $this->actingAs($this->employeeUser)->post(route('portal.leave.cancel', $leave))->assertSessionHasNoErrors();
        $this->assertEquals(10, $employee->fresh()->annual_leave_balance);
        $this->assertSame('cancelled', $leave->fresh()->status);
        $this->assertSame(1, LeaveLedgerEntry::where('entry_type', 'reversal')->count());
    }

    public function test_sick_leave_balance_counts_approved_days_this_year(): void
    {
        LeaveType::ensureDefaultsSeeded();
        $this->actingAs($this->hr)->post(route('leave.record'), [
            'employee_id' => $this->employeeUser->employee->id, 'leave_type' => 'sick',
            'start_date' => '2026-12-01', 'end_date' => '2026-12-04', 'approve' => 1,
        ])->assertSessionHasNoErrors();

        $this->assertSame('approved', LeaveRequest::firstOrFail()->status);
        $balances = app(\App\Services\LeaveService::class)->balances($this->employeeUser->employee->fresh());
        $this->assertEquals(86, $balances['sick']['balance']); // 90 - 4
    }

    public function test_payroll_accrual_and_reopen_are_in_the_ledger(): void
    {
        $this->actingAs($this->admin)->post('/payroll', ['period' => '2026-12']);
        $run = PayrollRun::firstOrFail();
        $this->actingAs($this->admin)->post(route('payroll.approve', $run))->assertSessionHasNoErrors();

        $employeeId = $this->employeeUser->employee->id;
        $this->assertSame(1, LeaveLedgerEntry::where('employee_id', $employeeId)->where('entry_type', 'accrual')->count());

        $this->actingAs($this->admin)->post(route('payroll.reopen', $run), ['reason' => 'Correcting overtime'])->assertSessionHasNoErrors();
        $reversal = LeaveLedgerEntry::where('employee_id', $employeeId)->where('entry_type', 'reversal')->firstOrFail();
        $this->assertEquals(-(float) $run->statutoryRuleVersion->annual_leave_days_per_month, $reversal->days);
        $this->assertSame($run->id, $reversal->payroll_run_id);
    }

    public function test_unpaid_leave_across_two_months_is_split_between_payrolls(): void
    {
        $employee = $this->employeeUser->employee;
        // Mon 28 Dec 2026 – Fri 8 Jan 2027: 4 working days in December (28–31), 5 in January (New Year's Day is a holiday).
        $this->actingAs($this->hr)->post(route('leave.record'), [
            'employee_id' => $employee->id, 'leave_type' => 'unpaid', 'start_date' => '2026-12-28', 'end_date' => '2027-01-08', 'approve' => 1,
        ])->assertSessionHasNoErrors();
        $this->assertEquals(9, LeaveRequest::firstOrFail()->days); // 10 weekdays less New Year's Day

        $this->actingAs($this->admin)->post('/payroll', ['period' => '2026-12']);
        $item = PayrollRun::firstOrFail()->items()->where('employee_id', $employee->id)->firstOrFail();
        $this->assertEquals(4, $item->unpaid_leave_days);
    }

    public function test_staff_adjustment_of_annual_balance_is_logged(): void
    {
        $employee = $this->employeeUser->employee;
        app(\App\Services\LeaveService::class)->adjustAnnual($employee, (float) $employee->annual_leave_balance + 2.5, $this->hr, 'Carried over');

        $entry = LeaveLedgerEntry::where('entry_type', 'adjustment')->firstOrFail();
        $this->assertEquals(2.5, $entry->days);
        $this->assertSame($this->hr->id, $entry->recorded_by);
    }

    public function test_pages_render_and_leave_types_are_admin_settings(): void
    {
        $this->actingAs($this->hr)->get(route('leave.index'))->assertOk()->assertSee('Public holidays 2026')->assertSee('Christmas Day');
        $this->actingAs($this->hr)->get(route('leave.ledger', $this->employeeUser->employee))->assertOk()->assertSee($this->employeeUser->employee->full_name);
        $this->actingAs($this->employeeUser)->get(route('portal.leave'))->assertOk()->assertSee('days left');

        $this->actingAs($this->hr)->get(route('settings.leave-types.index'))->assertStatus(403);
        $this->actingAs($this->admin)->get(route('settings.leave-types.index'))->assertOk()->assertSee('Family responsibility leave');

        $this->actingAs($this->admin)->post(route('settings.leave-types.store'), ['name' => 'Study leave', 'days_per_year' => 10, 'is_paid' => 1])->assertSessionHasNoErrors();
        $this->assertTrue(LeaveType::where('code', 'study_leave')->exists());

        $sick = LeaveType::where('code', 'sick')->firstOrFail();
        $this->actingAs($this->admin)->put(route('settings.leave-types.update', $sick), ['name' => 'Sick leave', 'days_per_year' => 120, 'is_paid' => 1, 'is_active' => 1])->assertSessionHasNoErrors();
        $this->assertEquals(120, $sick->fresh()->days_per_year);
    }
}
