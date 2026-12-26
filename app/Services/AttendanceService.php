<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\AttendanceApology;
use App\Models\AttendanceRecord;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\PayComponent;
use App\Models\PayrollItem;
use App\Models\PayrollRun;
use App\Models\ShiftAssignment;
use App\Models\ShiftTemplate;
use App\Models\User;
use App\Models\WorkSite;
use App\Services\Payroll\PayrollRunService;
use App\Support\LeaveCalendar;
use App\Support\Tenant;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Clocking in and out with a geofence check, overtime rules and the monthly
 * summary that feeds a draft payroll run.
 *
 * Overtime rules (Employment Code Act defaults; HR can correct any record):
 * - public holiday, or a rostered employee's day off (Sunday when no roster): all hours are holiday overtime;
 * - otherwise hours beyond the rostered shift (or the company's daily hours) are normal overtime.
 */
class AttendanceService
{
    public function __construct(private readonly PayrollRunService $runs) {}

    /** A moment as local wall-clock time (rota times and work dates are local). */
    public static function local(CarbonInterface $at): Carbon
    {
        return Carbon::instance($at)->copy()->setTimezone(config('attendance.timezone'));
    }

    public function ensureEnabled(): void
    {
        if (! Tenant::company()?->attendance_enabled) {
            throw new RuntimeException('Attendance is switched off for this company.');
        }
    }

    public function openRecord(Employee $employee, ?CarbonInterface $at = null): ?AttendanceRecord
    {
        $at = $at ? Carbon::instance($at) : now();

        return AttendanceRecord::where('employee_id', $employee->id)->whereNull('clock_out_at')
            ->where('clock_in_at', '>=', $at->copy()->subHours((int) config('attendance.max_shift_hours')))
            ->where('clock_in_at', '<=', $at)
            ->latest('clock_in_at')->first();
    }

    /**
     * A punch made without signal is sent later with the phone's time. Accept it only within limits:
     * not in the future, not older than a day, so it cannot be used to rewrite history.
     */
    public function offlineTime(?string $clientTime): ?Carbon
    {
        if (! $clientTime) {
            return null;
        }
        $at = Carbon::parse($clientTime)->setTimezone(config('app.timezone'));
        if ($at->gt(now()->addMinutes(5)) || $at->lt(now()->subDay())) {
            throw new RuntimeException('This offline clock-in is too old or has the wrong time on the phone. Ask HR to add it.');
        }

        return $at->min(now());
    }

    /** The shift being clocked into now: today's, or last night's if it is still running. */
    public function currentAssignment(Employee $employee, ?CarbonInterface $at = null): ?ShiftAssignment
    {
        $at = $at ? Carbon::instance($at) : now();
        $today = self::local($at)->toDateString();
        $candidates = ShiftAssignment::with('template')->where('employee_id', $employee->id)
            ->onDates(self::local($at)->subDay()->toDateString(), $today)
            ->whereNotNull('published_at')->get();

        $yesterday = $candidates->first(fn ($a) => $a->work_date->toDateString() !== $today
            && $a->template->crossesMidnight() && $at->lt($a->template->windowOn($a->work_date)[1]));

        return $yesterday ?? $candidates->first(fn ($a) => $a->work_date->toDateString() === $today);
    }

    /** The shift template for a date: published roster override, or the employee's/company's WorkSchedule. */
    public function resolveTemplateFor(Employee $employee, CarbonInterface $date): ?ShiftTemplate
    {
        $assignment = $this->currentAssignment($employee, $date);
        if ($assignment?->template) {
            return $assignment->template;
        }

        $schedule = $employee->schedule();

        return $schedule?->shiftOn(self::local($date), (int) $employee->schedule_offset);
    }

    public function hasApprovedRemoteApology(Employee $employee, CarbonInterface $date): bool
    {
        return AttendanceApology::where('employee_id', $employee->id)
            ->whereDate('work_date', self::local($date)->toDateString())
            ->where('type', 'remote')
            ->where('status', 'approved')
            ->exists();
    }

    /** @param array{latitude?: ?float, longitude?: ?float, accuracy?: ?float} $location */
    public function clockIn(Employee $employee, array $location, ?CarbonInterface $at = null): AttendanceRecord
    {
        $this->ensureEnabled();
        $offline = $at !== null;
        $at = $at ? Carbon::instance($at) : now();
        if ($this->openRecord($employee, $at)) {
            throw new RuntimeException('You are already clocked in. Clock out first.');
        }

        $company = Tenant::company();
        $assignment = $this->currentAssignment($employee, $at);
        $workDate = $assignment?->work_date ?? self::local($at)->startOfDay();
        $template = $assignment?->template ?? $employee->schedule()?->shiftOn($workDate, (int) $employee->schedule_offset);
        [$site, $distance, $within] = $this->geofence($location, $assignment?->site);

        $bypass = (bool) $employee->bypass_geofence || $this->hasApprovedRemoteApology($employee, $workDate);
        $strict = (bool) ($company?->require_geofence_clock_in ?? true);
        $maxAccuracy = (int) ($company?->geofence_max_accuracy_m ?? config('attendance.max_accuracy_m', 150));

        if ($strict && ! $bypass && ! $offline && WorkSite::where('is_active', true)->exists()) {
            if (! isset($location['latitude'], $location['longitude'])) {
                throw new RuntimeException('Location is required to clock in. Enable GPS/location access and try again.');
            }
            if (isset($location['accuracy']) && $location['accuracy'] > $maxAccuracy) {
                throw new RuntimeException('Your GPS signal is too weak (±'.round($location['accuracy']).' m). Move closer to an open area or window and try again.');
            }
            if ($within === false) {
                $where = $site ? " ({$distance} m from {$site->name}; allowed within {$site->radius_m} m)" : '';
                throw new RuntimeException("You must be at your work site to clock in{$where}.");
            }
        }

        $scheduledEnd = $template ? $template->windowOn($workDate)[1]->setTimezone(config('app.timezone')) : null;

        return AttendanceRecord::create([
            'employee_id' => $employee->id,
            'shift_assignment_id' => $assignment?->id,
            'work_site_id' => $site?->id,
            'work_date' => $workDate->toDateString(),
            'clock_in_at' => $at,
            'scheduled_end_at' => $scheduledEnd,
            'in_latitude' => $location['latitude'] ?? null,
            'in_longitude' => $location['longitude'] ?? null,
            'in_accuracy_m' => isset($location['accuracy']) ? (int) round($location['accuracy']) : null,
            'in_distance_m' => $distance,
            'in_within_geofence' => $within,
            'last_seen_at' => $at,
            'last_within_geofence' => $within,
            'is_night' => (bool) $template?->is_night,
            'source' => $offline ? 'offline' : 'web',
        ]);
    }

    public function clockOut(Employee $employee, array $location, ?CarbonInterface $at = null): AttendanceRecord
    {
        $this->ensureEnabled();
        $offline = $at !== null;
        $at = $at ? Carbon::instance($at) : now();
        $record = $this->openRecord($employee, $at) ?? throw new RuntimeException('You are not clocked in.');
        [, , $within] = $this->geofence($location, $record->site);

        $record->fill([
            'clock_out_at' => $at,
            'source' => $offline ? 'offline' : $record->source,
            'out_latitude' => $location['latitude'] ?? null,
            'out_longitude' => $location['longitude'] ?? null,
            'out_accuracy_m' => isset($location['accuracy']) ? (int) round($location['accuracy']) : null,
            'out_within_geofence' => $within,
        ]);
        $this->computeHours($record);
        $record->save();

        return $record;
    }

    /** HR correction or a record entered by hand (forgotten clock-out, phone died). Always needs a reason. */
    public function correct(?AttendanceRecord $record, Employee $employee, string $clockIn, ?string $clockOut, string $reason, User $by): AttendanceRecord
    {
        // HR types local times.
        $tz = config('attendance.timezone');
        $in = Carbon::parse($clockIn, $tz)->setTimezone(config('app.timezone'));
        $out = $clockOut ? Carbon::parse($clockOut, $tz)->setTimezone(config('app.timezone')) : null;
        if ($out && $out->lte($in)) {
            throw new RuntimeException('Clock-out must be after clock-in.');
        }
        if ($out && $in->diffInHours($out) > (int) config('attendance.max_shift_hours')) {
            throw new RuntimeException('That is longer than one shift. Enter separate days.');
        }

        $record ??= new AttendanceRecord(['employee_id' => $employee->id]);
        $assignment = $record->assignment ?? $this->currentAssignment($employee, $in);
        $record->fill([
            'shift_assignment_id' => $assignment?->id,
            'work_date' => $assignment?->work_date->toDateString() ?? self::local($in)->toDateString(),
            'clock_in_at' => $in,
            'clock_out_at' => $out,
            'is_night' => (bool) $assignment?->template?->is_night,
            'source' => 'manual',
            'edit_reason' => $reason,
            'edited_by' => $by->id,
        ]);
        $record->setRelation('assignment', $assignment);
        $this->computeHours($record);
        $record->save();

        ActivityLog::record('attendance', "Corrected attendance for {$employee->full_name} on {$record->work_date->format('d M')}: {$reason}", route('attendance.index', ['date' => $record->work_date->toDateString()]));

        return $record;
    }

    /** Sets hours worked and the overtime split from the clock times. */
    public function computeHours(AttendanceRecord $record): void
    {
        if (! $record->clock_out_at) {
            $record->hours_worked = null;
            $record->overtime_normal_hours = 0;
            $record->overtime_holiday_hours = 0;

            return;
        }

        // Which shift was expected: the rostered one; with no roster that month, the one their work schedule gives.
        $template = $record->assignment?->template;
        $schedule = null;
        $restDay = false;
        if (! $record->assignment) {
            if ($this->hasRosterThatMonth($record->employee_id, $record->work_date)) {
                $restDay = true;
            } else {
                $employee = $record->employee ?? Employee::find($record->employee_id);
                $schedule = $employee?->schedule();
                $template = $schedule?->shiftOn($record->work_date, (int) $employee->schedule_offset);
                // On a work schedule, a day it gives no shift is a rest day; without one, Sunday is.
                $restDay = $schedule ? $template === null : $record->work_date->isSunday();
            }
        }
        $rawMinutes = max(0, $record->clock_in_at->diffInMinutes($record->clock_out_at));
        $breakMinutes = $this->calculateBreakMinutes($record, $template, $rawMinutes);
        $record->break_minutes_deducted = $breakMinutes;
        $hours = max(0, ($rawMinutes - $breakMinutes) / 60);
        $step = (float) config('attendance.rounding_hours', 0.25);
        $round = fn (float $h) => $step > 0 ? floor($h / $step + 1e-9) * $step : round($h, 2);

        $record->hours_worked = round($hours, 2);
        if ($restDay || LeaveCalendar::isHoliday($record->work_date)) {
            $record->overtime_normal_hours = 0;
            $record->overtime_holiday_hours = $round($hours);
        } else {
            $scheduled = $template ? $template->paidHours() : (float) (Tenant::company()?->attendance_daily_hours ?? 8);
            $record->overtime_normal_hours = $round(max(0, $hours - $scheduled));
            $record->overtime_holiday_hours = 0;
        }
    }

    /** Rostered staff: a day with no shift while they have published shifts that month is a rest day. */
    private function calculateBreakMinutes(AttendanceRecord $record, ?ShiftTemplate $template, int $rawMinutes): int
    {
        if (! $template || $template->break_minutes <= 0 || $template->break_is_paid) {
            return 0;
        }

        $breakWindow = $template->breakWindowOn($record->work_date);
        if ($breakWindow) {
            [$bStart, $bEnd] = $breakWindow;
            $bStartUtc = $bStart->copy()->setTimezone(config('app.timezone'));
            $bEndUtc = $bEnd->copy()->setTimezone(config('app.timezone'));
            $overlapStart = $record->clock_in_at->gt($bStartUtc) ? $record->clock_in_at : $bStartUtc;
            $overlapEnd = $record->clock_out_at->lt($bEndUtc) ? $record->clock_out_at : $bEndUtc;
            if ($overlapEnd->gt($overlapStart)) {
                return (int) min($template->break_minutes, $overlapStart->diffInMinutes($overlapEnd));
            }

            return 0;
        }

        $minMinutes = (int) round(((float) ($template->min_hours_for_break ?? 5.0)) * 60);

        return $rawMinutes >= $minMinutes ? (int) $template->break_minutes : 0;
    }

    private function hasRosterThatMonth(int $employeeId, CarbonInterface $date): bool
    {
        return ShiftAssignment::where('employee_id', $employeeId)
            ->onDates($date->copy()->startOfMonth()->toDateString(), $date->copy()->endOfMonth()->toDateString())
            ->whereNotNull('published_at')->exists();
    }

    /** @return array{0: ?WorkSite, 1: ?int, 2: ?bool} nearest site, distance (m), inside its radius */
    public function geofence(array $location, ?WorkSite $preferred = null): array
    {
        $lat = $location['latitude'] ?? null;
        $lng = $location['longitude'] ?? null;
        $sites = WorkSite::where('is_active', true)->get();

        if ($sites->isEmpty()) {
            return [null, null, null];
        }
        if ($lat === null || $lng === null) {
            return [$preferred, null, false];
        }

        $site = $preferred ?? $sites->sortBy(fn (WorkSite $s) => $s->distanceTo($lat, $lng))->first();
        $distance = $site->distanceTo($lat, $lng);

        return [$site, $distance, $distance <= $site->radius_m];
    }

    /**
     * Exact hours between $in and $out that overlap Zambia's statutory night shift window (18:00–06:00 local).
     */
    public static function nightWindowHours(CarbonInterface $in, CarbonInterface $out): float
    {
        $start = self::local($in);
        $end = self::local($out);
        if ($end->lte($start)) {
            return 0.0;
        }

        $minutes = 0;
        $cursor = $start->copy()->startOfMinute();
        $endMinute = $end->copy()->startOfMinute();

        // Step through day boundaries efficiently (at most a couple of days per shift)
        $day = $cursor->copy()->startOfDay()->subDay();
        $lastDay = $endMinute->copy()->startOfDay()->addDay();

        while ($day->lte($lastDay)) {
            $winStart = $day->copy()->setTime(18, 0);
            $winEnd = $day->copy()->addDay()->setTime(6, 0);
            $overlapStart = $cursor->gt($winStart) ? $cursor : $winStart;
            $overlapEnd = $endMinute->lt($winEnd) ? $endMinute : $winEnd;
            if ($overlapEnd->gt($overlapStart)) {
                $minutes += (int) $overlapStart->diffInMinutes($overlapEnd);
            }
            $day->addDay();
        }

        return round($minutes / 60, 2);
    }

    /**
     * One employee's month: hours, overtime, night shifts, night window hours, and rostered days missed without leave.
     *
     * @return array{days_worked: int, hours: float, ot_normal: float, ot_holiday: float, night_shifts: int, night_hours: float, absent_days: int, open: int, flagged: int}
     */
    public function monthSummary(Employee $employee, string $period): array
    {
        $start = Carbon::createFromFormat('Y-m', $period)->startOfMonth();
        $end = $start->copy()->endOfMonth();
        $records = AttendanceRecord::where('employee_id', $employee->id)
            ->onDates($start->toDateString(), $end->toDateString())->get();
        $closed = $records->whereNotNull('clock_out_at');

        $workedDates = $records->map(fn ($r) => $r->work_date->toDateString())->unique();
        $leave = LeaveRequest::where('employee_id', $employee->id)->where('status', 'approved')
            ->whereDate('start_date', '<=', $end)->whereDate('end_date', '>=', $start)->get();
        $absent = ShiftAssignment::where('employee_id', $employee->id)->whereNotNull('published_at')
            ->onDates($start->toDateString(), min($end, now()->subDay())->toDateString())
            ->get()
            ->filter(fn ($a) => ! $workedDates->contains($a->work_date->toDateString())
                && ! $leave->contains(fn ($l) => $a->work_date->between($l->start_date, $l->end_date))
                && ! LeaveCalendar::isHoliday($a->work_date))
            ->count();

        $nightHours = round((float) $closed->sum(
            fn (AttendanceRecord $r) => self::nightWindowHours($r->clock_in_at, $r->clock_out_at)
        ), 2);

        return [
            'days_worked' => $workedDates->count(),
            'hours' => round((float) $closed->sum('hours_worked'), 2),
            'ot_normal' => round((float) $closed->sum('overtime_normal_hours'), 2),
            'ot_holiday' => round((float) $closed->sum('overtime_holiday_hours'), 2),
            'night_shifts' => $closed->where('is_night', true)->count(),
            'night_hours' => $nightHours,
            'absent_days' => $absent,
            'open' => $records->whereNull('clock_out_at')->count(),
            'flagged' => $records->filter->isFlagged()->count(),
        ];
    }

    /**
     * Fill a draft regular run from attendance: overtime hours, unpaid days (approved unpaid leave
     * + rostered days missed) and a night allowance line. Safe to repeat: values are recomputed.
     *
     * @return array{updated: int, skipped: int}
     */
    public function pullIntoRun(PayrollRun $run, User $by): array
    {
        $this->ensureEnabled();
        if ($run->isLocked() || $run->isOffCycle()) {
            throw new RuntimeException('Attendance can only be pulled into a draft regular run.');
        }

        $periodStart = Carbon::createFromFormat('Y-m', $run->period)->startOfMonth();
        $periodEnd = $periodStart->copy()->endOfMonth();
        $night = PayComponent::where('code', config('attendance.night_component_code'))->where('category', 'earning')->first();
        $updated = 0;
        $skipped = 0;

        DB::transaction(function () use ($run, $periodStart, $periodEnd, $night, &$updated, &$skipped) {
            $run->items()->with('employee', 'lines')->get()->each(function (PayrollItem $item) use ($run, $periodStart, $periodEnd, $night, &$updated, &$skipped) {
                $summary = $this->monthSummary($item->employee, $run->period);
                if ($summary['days_worked'] === 0 && $summary['absent_days'] === 0) {
                    $skipped++;

                    return;
                }

                $lines = $item->lines->map(fn ($l) => $l->only([
                    'pay_component_id', 'category', 'code', 'name', 'calculation_type', 'rate', 'quantity',
                    'is_taxable', 'is_pro_rata', 'consent_signed', 'source', 'save_to_contract', 'notes',
                ]))->reject(fn ($l) => $night && $l['code'] === $night->code && $l['source'] === 'one_off')->values()->all();

                if ($night && $summary['night_shifts'] > 0) {
                    $lines[] = [
                        'pay_component_id' => $night->id, 'category' => 'earning', 'code' => $night->code, 'name' => $night->name,
                        'calculation_type' => 'rate_x_qty', 'rate' => (float) $night->default_value, 'quantity' => $summary['night_shifts'],
                        'is_taxable' => (bool) $night->is_taxable, 'is_pro_rata' => false, 'consent_signed' => true,
                        'source' => 'one_off', 'save_to_contract' => false, 'notes' => 'From attendance',
                    ];
                }

                $leaveDays = $this->runs->unpaidLeaveDaysFor($item->employee_id, $periodStart, $periodEnd);
                $this->runs->updateItem($item, [
                    'working_days_in_month' => $item->working_days_in_month,
                    'unpaid_leave_days' => min(31, $leaveDays + $summary['absent_days']),
                    'overtime_normal_hours' => min(200, $summary['ot_normal']),
                    'overtime_holiday_hours' => min(200, $summary['ot_holiday']),
                    'night_shift_hours' => min(400, $summary['night_hours']),
                    'lines' => $lines,
                ]);
                $item->forceFill(['leave_unpaid_days' => $leaveDays])->save();
                $updated++;
            });
        });

        ActivityLog::record('payroll', "Pulled attendance into {$run->displayName()} for {$updated} ".($updated === 1 ? 'person' : 'people'), route('payroll.show', $run));

        return ['updated' => $updated, 'skipped' => $skipped];
    }
}
