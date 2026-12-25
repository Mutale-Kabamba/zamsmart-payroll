<?php

namespace Tests\Feature;

use App\Models\AttendanceRecord;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\PayrollRun;
use App\Models\ShiftAssignment;
use App\Models\ShiftTemplate;
use App\Models\User;
use App\Models\WorkSchedule;
use App\Support\Tenant;
use Carbon\Carbon;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WorkScheduleTest extends TestCase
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
        Carbon::setTestNow('2026-12-14 09:00:00'); // Monday
        $this->admin = User::where('email', 'admin@zamsmart.co.zm')->firstOrFail();
        $this->hr = User::where('email', 'hr@zamsmart.co.zm')->firstOrFail();
        $this->employeeUser = User::where('email', 'mwansa@zamsmart.co.zm')->firstOrFail();
        $this->employee = $this->employeeUser->employee;
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        Tenant::forget();
        parent::tearDown();
    }

    private function preset(string $key, array $extra = []): WorkSchedule
    {
        $this->actingAs($this->admin)->post(route('settings.working-hours.presets.store'), ['preset' => $key, ...$extra])
            ->assertSessionHasNoErrors()->assertRedirect();
        Tenant::set($this->admin->company);

        return WorkSchedule::latest('id')->firstOrFail();
    }

    public function test_three_shift_rotation_uses_the_hours_typed_and_staggers_crews(): void
    {
        $schedule = $this->preset('three_shifts', [
            'name' => 'Plant crews', 'anchor_date' => '2026-12-14',
            'shifts' => ['m' => ['start' => '07:00', 'end' => '15:00', 'break' => 30], 'a' => ['start' => '15:00', 'end' => '23:00'], 'n' => ['start' => '23:00', 'end' => '07:00']],
        ]);

        $this->assertSame('rotating', $schedule->kind);
        $this->assertSame(21, $schedule->length());
        $this->assertTrue($schedule->is_default, 'The first schedule becomes the default.');
        $morning = ShiftTemplate::where('name', 'Morning')->firstOrFail();
        $this->assertSame('07:00', $morning->start_time);
        $this->assertTrue(ShiftTemplate::where('name', 'Night')->firstOrFail()->is_night);

        $monday = Carbon::parse('2026-12-14');
        $this->assertSame('Morning', $schedule->shiftOn($monday)->name);
        $this->assertNull($schedule->shiftOn($monday->copy()->addDays(5)), 'Saturday of week 1 is off.');
        $this->assertSame('Afternoon', $schedule->shiftOn($monday->copy()->addDays(7))->name);
        $this->assertSame('Night', $schedule->shiftOn($monday->copy()->addDays(14))->name);
        $this->assertSame('Morning', $schedule->shiftOn($monday->copy()->addDays(21))->name, 'The cycle repeats.');
        $this->assertSame('Afternoon', $schedule->shiftOn($monday, 7)->name, 'Crew B starts on day 8.');
        $this->assertEqualsWithDelta(37.5, $schedule->weeklyHours(), 0.1);

        $this->actingAs($this->admin)->post(route('settings.working-hours.assign', $schedule), [
            'employees' => [$this->employee->id => ['on' => 1, 'start_day' => 8]],
        ])->assertSessionHasNoErrors();
        $this->employee->refresh();
        $this->assertSame($schedule->id, $this->employee->work_schedule_id);
        $this->assertSame(7, $this->employee->schedule_offset);
        $this->assertSame('Afternoon', $this->employee->schedule()->shiftOn($monday, $this->employee->schedule_offset)->name);
    }

    public function test_saturday_half_day_counts_half_for_leave_and_pay(): void
    {
        $schedule = $this->preset('weekdays_saturday');
        $this->assertEqualsWithDelta(5.5, $schedule->workingDaysPerWeek(), 0.01);
        $this->assertStringContainsString('Mon–Fri 08:00–17:00', $schedule->summary());
        $this->assertStringContainsString('Sat 08:00–13:00', $schedule->summary());

        // Monday to Sunday of one week: 5 weekdays + half a Saturday.
        $this->actingAs($this->employeeUser)->post(route('portal.leave.store'), [
            'leave_type' => 'unpaid', 'start_date' => '2027-01-11', 'end_date' => '2027-01-17',
        ])->assertSessionHasNoErrors();
        Tenant::set($this->admin->company);
        $this->assertEqualsWithDelta(5.5, LeaveRequest::where('employee_id', $this->employee->id)->latest('id')->value('days'), 0.01);

        // December 2026: 23 weekdays + 4 Saturdays at half a day.
        $this->actingAs($this->admin)->post('/payroll', ['period' => '2026-12'])->assertSessionHasNoErrors();
        Tenant::set($this->admin->company);
        $item = PayrollRun::where('period', '2026-12')->firstOrFail()->items()->where('employee_id', $this->employee->id)->firstOrFail();
        $this->assertEqualsWithDelta(25.0, $item->working_days_in_month, 0.01);
    }

    public function test_without_a_schedule_everything_stays_monday_to_friday(): void
    {
        $this->actingAs($this->employeeUser)->post(route('portal.leave.store'), [
            'leave_type' => 'unpaid', 'start_date' => '2027-01-11', 'end_date' => '2027-01-17',
        ])->assertSessionHasNoErrors();
        Tenant::set($this->admin->company);
        $this->assertEqualsWithDelta(5.0, LeaveRequest::where('employee_id', $this->employee->id)->latest('id')->value('days'), 0.01);

        $this->actingAs($this->admin)->post('/payroll', ['period' => '2026-12']);
        Tenant::set($this->admin->company);
        $this->assertEqualsWithDelta(22.0, PayrollRun::where('period', '2026-12')->firstOrFail()->items()->first()->working_days_in_month, 0.01);
    }

    public function test_roster_follows_each_persons_schedule_and_skips_holidays(): void
    {
        $this->admin->company->update(['attendance_enabled' => true]);
        $office = $this->preset('weekdays');
        $site = $this->preset('2-2-4', ['anchor_date' => '2026-12-21']);
        Tenant::set($this->admin->company);
        $colleague = Employee::where('status', 'active')->where('id', '!=', $this->employee->id)->firstOrFail();
        $colleague->update(['work_schedule_id' => $site->id]);

        $this->actingAs($this->admin)->post(route('attendance.roster.generate'), [
            'employee_ids' => [$this->employee->id, $colleague->id], 'start_date' => '2026-12-21', 'weeks' => 1,
        ])->assertSessionHasNoErrors();
        Tenant::set($this->admin->company);

        $mine = ShiftAssignment::where('employee_id', $this->employee->id)->get();
        $this->assertCount(4, $mine, 'Mon–Fri on the default office schedule, minus Christmas Day.');
        $this->assertFalse($mine->contains(fn ($a) => $a->work_date->toDateString() === '2026-12-25'));
        $theirs = ShiftAssignment::where('employee_id', $colleague->id)->with('template')->orderBy('work_date')->get();
        $this->assertSame(['Day 12h', 'Day 12h', 'Night 12h', 'Night 12h'], $theirs->pluck('template.name')->all());
        $this->assertSame($office->id, $this->employee->fresh()->schedule()->id);
    }

    public function test_overtime_without_a_roster_follows_the_schedule(): void
    {
        $this->admin->company->update(['attendance_enabled' => true]);
        $this->preset('weekdays_saturday');
        $this->employeeUser->refresh();

        // Saturday: a 5-hour half day is scheduled, so 7 hours worked is 2 hours of normal overtime.
        Carbon::setTestNow('2026-12-19 08:00:00');
        $this->actingAs($this->employeeUser)->postJson(route('portal.attendance.clock-in'))->assertOk();
        Carbon::setTestNow('2026-12-19 15:00:00');
        $this->actingAs($this->employeeUser)->postJson(route('portal.attendance.clock-out'))->assertOk();
        Tenant::set($this->admin->company);
        $saturday = AttendanceRecord::where('employee_id', $this->employee->id)->latest('id')->firstOrFail();
        $this->assertEqualsWithDelta(2.0, $saturday->overtime_normal_hours, 0.001);
        $this->assertEquals(0, $saturday->overtime_holiday_hours);

        // Sunday is a day off on this schedule: every hour is rest-day overtime.
        Carbon::setTestNow('2026-12-20 08:00:00');
        $this->actingAs($this->employeeUser)->postJson(route('portal.attendance.clock-in'))->assertOk();
        Carbon::setTestNow('2026-12-20 11:00:00');
        $this->actingAs($this->employeeUser)->postJson(route('portal.attendance.clock-out'))->assertOk();
        Tenant::set($this->admin->company);
        $this->assertEqualsWithDelta(3.0, AttendanceRecord::where('employee_id', $this->employee->id)->latest('id')->value('overtime_holiday_hours'), 0.001);
    }

    public function test_editing_a_schedule_and_who_may_change_it(): void
    {
        $schedule = $this->preset('nine_to_five');
        $shiftId = $schedule->days[0];

        $this->actingAs($this->hr)->get(route('settings.working-hours.index'))->assertOk()->assertSee('Standard 9 to 5');
        $this->actingAs($this->hr)->get(route('settings.working-hours.edit', $schedule))->assertOk();
        $this->actingAs($this->admin)->get(route('settings.working-hours.edit', $schedule))->assertOk()->assertSee('Who works this schedule')->assertSee('Save schedule');
        $this->actingAs($this->hr)->post(route('settings.working-hours.presets.store'), ['preset' => 'weekdays'])->assertForbidden();
        $this->actingAs($this->hr)->put(route('settings.working-hours.update', $schedule), ['name' => 'X', 'kind' => 'weekly', 'days' => array_fill(0, 7, $shiftId)])->assertForbidden();
        $this->actingAs($this->employeeUser)->get(route('settings.working-hours.index'))->assertForbidden();

        // Admin turns it into Monday to Saturday.
        $this->actingAs($this->admin)->put(route('settings.working-hours.update', $schedule), [
            'name' => 'Six-day week', 'kind' => 'weekly', 'days' => [$shiftId, $shiftId, $shiftId, $shiftId, $shiftId, $shiftId, null], 'is_default' => 1,
        ])->assertSessionHasNoErrors();
        $schedule->refresh();
        $this->assertSame('Six-day week', $schedule->name);
        $this->assertEqualsWithDelta(6.0, $schedule->workingDaysPerWeek(), 0.01);

        $this->actingAs($this->admin)->put(route('settings.working-hours.update', $schedule), [
            'name' => 'Bad', 'kind' => 'weekly', 'days' => [null, null, null, null, null],
        ])->assertSessionHasErrors('days');
        $this->actingAs($this->admin)->put(route('settings.working-hours.update', $schedule), [
            'name' => 'Rotation', 'kind' => 'rotating', 'days' => [$shiftId, null],
        ])->assertSessionHasErrors('anchor_date');
    }
}
