<?php

namespace Tests\Feature;

use App\Models\AttendanceRecord;
use App\Models\Employee;
use App\Models\PayComponent;
use App\Models\PayrollRun;
use App\Models\ShiftAssignment;
use App\Models\ShiftSwap;
use App\Models\ShiftTemplate;
use App\Models\User;
use App\Models\WorkSchedule;
use App\Models\WorkSite;
use App\Services\RosterService;
use App\Support\Tenant;
use Carbon\Carbon;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttendanceTest extends TestCase
{
    use RefreshDatabase;

    private const SITE = ['latitude' => -15.4167, 'longitude' => 28.2833];

    private User $admin;

    private User $employeeUser;

    private Employee $employee;

    private ShiftTemplate $day;

    private ShiftTemplate $night;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Carbon::setTestNow('2026-12-13 10:00:00'); // Sunday
        $this->admin = User::where('email', 'admin@zamsmart.co.zm')->firstOrFail();
        $this->employeeUser = User::where('email', 'mwansa@zamsmart.co.zm')->firstOrFail();
        $this->employee = $this->employeeUser->employee;
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        Tenant::forget();
        parent::tearDown();
    }

    private function enable(): void
    {
        $this->admin->company->update(['attendance_enabled' => true]);
        $this->admin->refresh();
        $this->employeeUser->refresh();

        Tenant::run($this->admin->company, function () {
            WorkSite::create(['name' => 'Lusaka office', ...self::SITE, 'radius_m' => 200]);
            $this->day = ShiftTemplate::create(['name' => 'Day', 'start_time' => '07:00', 'end_time' => '15:00']);
            $this->night = ShiftTemplate::create(['name' => 'Night', 'start_time' => '19:00', 'end_time' => '07:00', 'is_night' => true]);
        });
    }

    /** 'weekdays' = Mon–Fri day shifts; '2-2-4' = D D N N O O O O rotating from $start. */
    private function rota(string $pattern, string $start, array $employeeIds = []): void
    {
        $schedule = Tenant::run($this->admin->company, fn () => $pattern === 'weekdays'
            ? WorkSchedule::create(['name' => 'Office', 'kind' => 'weekly', 'days' => [$this->day->id, $this->day->id, $this->day->id, $this->day->id, $this->day->id, null, null]])
            : WorkSchedule::create(['name' => 'Site', 'kind' => 'rotating', 'anchor_date' => $start, 'days' => [$this->day->id, $this->day->id, $this->night->id, $this->night->id, null, null, null, null]]));

        $this->actingAs($this->admin)->post(route('attendance.roster.generate'), [
            'employee_ids' => $employeeIds ?: [$this->employee->id], 'work_schedule_id' => $schedule->id,
            'start_date' => $start, 'weeks' => 1,
        ])->assertSessionHasNoErrors();
        $this->actingAs($this->admin)->post(route('attendance.roster.publish'), ['from' => $start, 'weeks' => 1])->assertSessionHasNoErrors();
    }

    private function punch(string $direction, ?array $location = self::SITE)
    {
        return $this->actingAs($this->employeeUser)->postJson(route("portal.attendance.clock-{$direction}"), $location ?? []);
    }

    private function record(): AttendanceRecord
    {
        Tenant::set($this->admin->company);

        return AttendanceRecord::where('employee_id', $this->employee->id)->latest('id')->firstOrFail();
    }

    public function test_module_is_off_until_the_employer_switches_it_on(): void
    {
        $this->actingAs($this->admin)->get(route('attendance.index'))->assertForbidden();
        $this->punch('in')->assertForbidden();
        $this->actingAs($this->admin)->get(route('dashboard'))->assertDontSee(route('attendance.index'));
        $this->actingAs($this->employeeUser)->get(route('portal.index'))->assertDontSee('clockCard(', false);

        $this->enable();
        $this->actingAs($this->admin)->get(route('attendance.index'))->assertOk();
        $this->actingAs($this->employeeUser)->get(route('portal.index'))->assertSee('clockCard(', false);
        $this->get(route('portal.index'))->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=(self), payment=(), usb=()');
    }

    public function test_clock_in_at_site_and_overtime_beyond_the_shift(): void
    {
        $this->enable();
        $this->rota('weekdays', '2026-12-14');

        Carbon::setTestNow('2026-12-14 06:55:00');
        $this->punch('in')->assertOk()->assertJson(['within_geofence' => true]);
        $this->punch('in')->assertStatus(422);

        Carbon::setTestNow('2026-12-14 17:10:00');
        $this->punch('out')->assertOk();

        $r = $this->record();
        $this->assertSame('2026-12-14', $r->work_date->toDateString());
        $this->assertEqualsWithDelta(10.25, $r->hours_worked, 0.001);
        $this->assertEqualsWithDelta(2.25, $r->overtime_normal_hours, 0.001);
        $this->assertEquals(0, $r->overtime_holiday_hours);
        $this->assertFalse($r->isFlagged());
    }

    public function test_away_from_site_or_without_location_is_kept_but_flagged(): void
    {
        $this->enable();
        Carbon::setTestNow('2026-12-14 07:00:00');
        $this->punch('in', ['latitude' => -12.8, 'longitude' => 28.2])->assertOk()->assertJson(['within_geofence' => false]);
        $r = $this->record();
        $this->assertTrue($r->isFlagged());
        $this->assertGreaterThan(200000, $r->in_distance_m);

        Carbon::setTestNow('2026-12-14 15:00:00');
        $this->punch('out', null)->assertOk()->assertJsonFragment(['within_geofence' => false]);
        $this->assertStringContainsString('not shared', $this->punch('in', null)->json('message'));

        $this->actingAs($this->admin)->get(route('attendance.index', ['date' => '2026-12-14']))->assertOk()->assertSee('outside site');
    }

    public function test_rest_days_and_public_holidays_are_holiday_overtime(): void
    {
        $this->enable();
        $this->rota('weekdays', '2026-12-21'); // Fri 25 Dec is Christmas

        Carbon::setTestNow('2026-12-26 08:00:00'); // Saturday, not rostered
        $this->punch('in');
        Carbon::setTestNow('2026-12-26 12:00:00');
        $this->punch('out');
        $this->assertEqualsWithDelta(4.0, $this->record()->overtime_holiday_hours, 0.001);

        Carbon::setTestNow('2026-12-25 07:00:00');
        $this->punch('in');
        Carbon::setTestNow('2026-12-25 15:00:00');
        $this->punch('out');
        $r = $this->record();
        $this->assertEqualsWithDelta(8.0, $r->overtime_holiday_hours, 0.001);
        $this->assertEquals(0, $r->overtime_normal_hours);
    }

    public function test_night_shift_across_midnight_belongs_to_its_start_date(): void
    {
        $this->enable();
        $this->rota('2-2-4', '2026-12-14'); // D D N N: nights on 16th and 17th

        Carbon::setTestNow('2026-12-16 18:55:00');
        $this->punch('in');
        Carbon::setTestNow('2026-12-17 07:05:00');
        $this->punch('out');

        $r = $this->record();
        $this->assertSame('2026-12-16', $r->work_date->toDateString());
        $this->assertTrue($r->is_night);
        $this->assertEquals(0, $r->overtime_normal_hours, '10 minutes over is under the 15-minute step.');
    }

    public function test_pull_into_draft_run_fills_overtime_missed_shifts_and_night_allowance(): void
    {
        $this->enable();
        $this->rota('2-2-4', '2026-12-14');
        Tenant::run($this->admin->company, fn () => PayComponent::create([
            'code' => 'NIGHT', 'name' => 'Night allowance', 'category' => 'earning', 'calculation_type' => 'rate_x_qty',
            'default_value' => 50, 'is_taxable' => true, 'is_pro_rata' => false, 'requires_consent' => false, 'is_active' => true,
        ]));

        // Works the 14th with 2h overtime and the night of the 16th; misses the 15th and the night of the 17th.
        foreach ([['2026-12-14 07:00', '2026-12-14 17:00'], ['2026-12-16 19:00', '2026-12-17 07:00']] as [$in, $out]) {
            Carbon::setTestNow($in);
            $this->punch('in');
            Carbon::setTestNow($out);
            $this->punch('out');
        }

        Carbon::setTestNow('2026-12-22 09:00:00');
        $this->actingAs($this->admin)->post('/payroll', ['period' => '2026-12']);
        Tenant::set($this->admin->company);
        $run = PayrollRun::where('period', '2026-12')->firstOrFail();

        $this->actingAs($this->admin)->post(route('payroll.attendance.pull', $run))->assertSessionHasNoErrors();
        $item = $run->items()->where('employee_id', $this->employee->id)->with('lines')->firstOrFail();
        $this->assertEqualsWithDelta(2.0, $item->overtime_normal_hours, 0.001);
        $this->assertEqualsWithDelta(2.0, $item->unpaid_leave_days, 0.001, 'Missed rostered shifts on the 15th and 17th.');
        $night = $item->lines->firstWhere('code', 'NIGHT');
        $this->assertNotNull($night);
        $this->assertEquals(1, $night->quantity);

        // Pulling again does not double anything.
        $this->actingAs($this->admin)->post(route('payroll.attendance.pull', $run));
        $item->refresh()->load('lines');
        $this->assertEqualsWithDelta(2.0, $item->unpaid_leave_days, 0.001);
        $this->assertSame(1, $item->lines->where('code', 'NIGHT')->count());

        // Only draft runs.
        $this->actingAs($this->admin)->post(route('payroll.approve', $run));
        $this->actingAs($this->admin)->post(route('payroll.attendance.pull', $run))->assertSessionHasErrors('attendance');
    }

    public function test_shift_swap_needs_the_colleague_then_hr(): void
    {
        $this->enable();
        Tenant::set($this->admin->company);
        $colleague = Employee::where('status', 'active')->whereKeyNot($this->employee->id)->firstOrFail();
        $this->rota('weekdays', '2026-12-14', [$this->employee->id]);

        $mine = ShiftAssignment::where('employee_id', $this->employee->id)->whereDate('work_date', '2026-12-15')->firstOrFail();
        $this->actingAs($this->employeeUser)->post(route('portal.swaps.store'), [
            'assignment_id' => $mine->id, 'colleague_id' => $colleague->id, 'note' => 'Clinic visit',
        ])->assertSessionHasNoErrors();
        $swap = ShiftSwap::firstOrFail();

        // HR cannot approve before the colleague agrees.
        $this->actingAs($this->admin)->post(route('attendance.swaps.decide', $swap), ['decision' => 'approve'])->assertSessionHasErrors('roster');

        app(RosterService::class)->respond($swap, $colleague, true);
        $this->actingAs($this->admin)->get(route('attendance.roster', ['week' => '2026-12-14']))->assertSee('Clinic visit');
        $this->actingAs($this->admin)->post(route('attendance.swaps.decide', $swap), ['decision' => 'approve'])->assertSessionHasNoErrors();

        $this->assertSame($colleague->id, $mine->fresh()->employee_id);
        $this->assertSame('approved', $swap->fresh()->status);

        // Someone else's shift cannot be offered.
        $this->actingAs($this->employeeUser)->post(route('portal.swaps.store'), ['assignment_id' => $mine->id, 'colleague_id' => $colleague->id])->assertSessionHasErrors('swap');
    }

    public function test_hr_correction_needs_a_reason_and_is_recorded(): void
    {
        $this->enable();
        Carbon::setTestNow('2026-12-15 18:00:00');

        $this->actingAs($this->admin)->post(route('attendance.correct'), [
            'employee_id' => $this->employee->id, 'clock_in' => '2026-12-15 08:00', 'clock_out' => '2026-12-15 17:00',
        ])->assertSessionHasErrors('reason');

        $this->actingAs($this->admin)->post(route('attendance.correct'), [
            'employee_id' => $this->employee->id, 'clock_in' => '2026-12-15 08:00', 'clock_out' => '2026-12-15 17:00', 'reason' => 'Phone battery died',
        ])->assertRedirect(route('attendance.index', ['date' => '2026-12-15']))->assertSessionHasNoErrors();

        $r = $this->record();
        $this->assertSame('manual', $r->source);
        $this->assertSame($this->admin->id, $r->edited_by);
        $this->assertEqualsWithDelta(1.0, $r->overtime_normal_hours, 0.001, '9 hours against the 8-hour company day.');
        $this->assertDatabaseHas('activity_logs', ['area' => 'attendance']);
    }

    public function test_another_employers_sites_and_shifts_are_invisible(): void
    {
        $this->enable();
        $other = \App\Models\CompanyProfile::create(['name' => 'Other Ltd', 'tpin' => '2000000009', 'status' => \App\Models\CompanyProfile::STATUS_APPROVED, 'pay_day' => 28, 'wcfcb_rate' => 0.015, 'attendance_enabled' => true]);
        [$site, $template, $schedule] = Tenant::run($other, function () {
            $template = ShiftTemplate::create(['name' => 'Other shift', 'start_time' => '06:00', 'end_time' => '14:00']);

            return [
                WorkSite::create(['name' => 'Other depot', 'latitude' => 1, 'longitude' => 1]),
                $template,
                WorkSchedule::create(['name' => 'Other schedule', 'kind' => 'weekly', 'days' => [$template->id, null, null, null, null, null, null]]),
            ];
        });

        $this->actingAs($this->admin)->get(route('attendance.setup'))->assertOk()->assertDontSee('Other depot')->assertDontSee('Other schedule');
        $this->actingAs($this->admin)->get(route('settings.working-hours.index'))->assertOk()->assertDontSee('Other shift')->assertDontSee('Other schedule');
        $this->actingAs($this->admin)->patch(route('attendance.sites.update', $site), ['toggle' => 1])->assertNotFound();
        $this->actingAs($this->admin)->patch(route('settings.working-hours.shifts.update', $template), ['toggle' => 1])->assertNotFound();
        $this->actingAs($this->admin)->get(route('settings.working-hours.edit', $schedule))->assertNotFound();
        $this->actingAs($this->admin)->post(route('attendance.roster.generate'), [
            'employee_ids' => [$this->employee->id], 'work_schedule_id' => $schedule->id,
            'start_date' => '2026-12-14', 'weeks' => 1,
        ])->assertNotFound();
    }
}
