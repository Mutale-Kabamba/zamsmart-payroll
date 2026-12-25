<?php

namespace App\Services;

use App\Models\AttendanceApology;
use App\Models\AttendancePrompt;
use App\Models\AttendanceRecord;
use App\Models\CompanyProfile;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\ShiftTemplate;
use App\Models\WorkSite;
use App\Support\LeaveCalendar;
use App\Support\Tenant;
use Carbon\Carbon;
use Carbon\CarbonInterface;

/**
 * Smart geofence prompts & 20-minute post-COB auto clock-out state machine.
 */
class AttendanceAutomationService
{
    public function __construct(
        private readonly AttendanceService $attendance,
        private readonly WebPushService $push,
    ) {}

    /**
     * Single source of truth: is today a working day for this employee with no holiday, leave, or apology?
     *
     * @return array{eligible: bool, reason: ?string, template: ?ShiftTemplate, site: ?WorkSite, start: ?Carbon, end: ?Carbon}
     */
    public function checkEligibility(Employee $employee, ?CarbonInterface $at = null): array
    {
        $now = $at ? Carbon::instance($at) : now();
        $local = AttendanceService::local($now);
        $date = $local->copy()->startOfDay();

        if ($employee->status !== 'active') {
            return ['eligible' => false, 'reason' => 'inactive', 'template' => null, 'site' => null, 'start' => null, 'end' => null];
        }

        if ($employee->hire_date && $date->lt($employee->hire_date)) {
            return ['eligible' => false, 'reason' => 'before_hire', 'template' => null, 'site' => null, 'start' => null, 'end' => null];
        }

        if (LeaveCalendar::isHoliday($date)) {
            return ['eligible' => false, 'reason' => 'holiday', 'template' => null, 'site' => null, 'start' => null, 'end' => null];
        }

        $onLeave = LeaveRequest::where('employee_id', $employee->id)
            ->where('status', 'approved')
            ->whereDate('start_date', '<=', $date->toDateString())
            ->whereDate('end_date', '>=', $date->toDateString())
            ->exists();

        if ($onLeave) {
            return ['eligible' => false, 'reason' => 'leave', 'template' => null, 'site' => null, 'start' => null, 'end' => null];
        }

        $apology = AttendanceApology::where('employee_id', $employee->id)
            ->whereDate('work_date', $date->toDateString())
            ->where('status', 'approved')
            ->whereIn('type', ['sick', 'absent', 'other'])
            ->exists();

        if ($apology) {
            return ['eligible' => false, 'reason' => 'apology', 'template' => null, 'site' => null, 'start' => null, 'end' => null];
        }

        $assignment = $this->attendance->currentAssignment($employee, $now);
        $template = $assignment?->template ?? $employee->schedule()?->shiftOn($date, (int) $employee->schedule_offset);

        if (! $template) {
            return ['eligible' => false, 'reason' => 'day_off', 'template' => null, 'site' => null, 'start' => null, 'end' => null];
        }

        [$startLocal, $endLocal] = $template->windowOn($assignment?->work_date ?? $date);
        $appTz = config('app.timezone');

        return [
            'eligible' => true,
            'reason' => null,
            'template' => $template,
            'site' => $assignment?->site,
            'start' => $startLocal->setTimezone($appTz),
            'end' => $endLocal->setTimezone($appTz),
        ];
    }

    /**
     * Handles a live location ping from the PWA or a future native mobile wrapper.
     *
     * @param  array{latitude?: ?float, longitude?: ?float, accuracy?: ?float}  $location
     * @return array<string, mixed>
     */
    public function handleLocationPing(Employee $employee, array $location, ?CarbonInterface $at = null): array
    {
        $company = Tenant::company();
        if (! $company || ! $company->attendance_enabled) {
            return ['action' => 'disabled'];
        }

        $now = $at ? Carbon::instance($at) : now();
        $maxAccuracy = (int) ($company->geofence_max_accuracy_m ?? config('attendance.max_accuracy_m', 150));

        // Ignore wildly inaccurate cell-tower jumps so we don't falsely start the 20-min departure timer.
        if (isset($location['accuracy']) && $location['accuracy'] > $maxAccuracy) {
            return ['action' => 'ignored_low_accuracy', 'accuracy' => $location['accuracy']];
        }

        $open = $this->attendance->openRecord($employee, $now);

        if (! $open) {
            $eligibility = $this->checkEligibility($employee, $now);
            if (! $eligibility['eligible']) {
                return ['action' => 'skip', 'reason' => $eligibility['reason']];
            }

            [$site, $distance, $within] = $this->attendance->geofence($location, $eligibility['site']);
            if ($within === true) {
                $this->sendPromptOnce($employee, AttendanceService::local($now)->toDateString(), 'arrival_clock_in', [
                    'title' => 'Clock in at '.($site?->name ?? 'work'),
                    'body' => "You're at your workplace. Tap to clock in for your {$eligibility['template']->name} ({$eligibility['template']->timesLabel()}) shift.",
                    'url' => '/portal?action=clock-in',
                    'tag' => 'zs-clock-in',
                    'actions' => [['action' => 'clock-in', 'title' => 'Clock in']],
                ]);

                return [
                    'action' => 'prompt_clock_in',
                    'site' => $site?->name,
                    'distance_m' => $distance,
                    'shift' => $eligibility['template']->name,
                    'times' => $eligibility['template']->timesLabel(),
                ];
            }

            return ['action' => 'outside_site', 'distance_m' => $distance];
        }

        // Employee is currently clocked in — update last seen geofence state.
        [$site, $distance, $within] = $this->attendance->geofence($location, $open->site);
        $open->last_seen_at = $now;
        $open->last_within_geofence = $within;

        $scheduledEnd = $open->scheduled_end_at;
        if (! $scheduledEnd) {
            $template = $open->assignment?->template ?? $employee->schedule()?->shiftOn($open->work_date, (int) $employee->schedule_offset);
            if ($template) {
                $scheduledEnd = $template->windowOn($open->work_date)[1]->setTimezone(config('app.timezone'));
                $open->scheduled_end_at = $scheduledEnd;
            }
        }

        $awayLimit = max(1, (int) ($company->auto_clock_out_after_away_minutes ?? 20));

        // Before COB / end of shift: never arm the 20-minute departure timer.
        if (! $scheduledEnd || $now->lt($scheduledEnd)) {
            $open->away_since_at = null;
            $open->save();

            return ['action' => 'on_shift', 'within_geofence' => $within, 'distance_m' => $distance];
        }

        // Past COB and still at the workplace: keep counting!
        if ($within === true) {
            $open->away_since_at = null;
            $open->save();

            return ['action' => 'counting', 'within_geofence' => true, 'away_since' => null, 'distance_m' => $distance];
        }

        // Past COB and away from the workplace: start or evaluate the 20-minute departure timer.
        if ($within === false) {
            if (! $open->away_since_at) {
                $open->away_since_at = $now;
                $open->save();

                return [
                    'action' => 'away_timer_started',
                    'within_geofence' => false,
                    'away_since' => $now->toIso8601String(),
                    'auto_out_in_minutes' => $awayLimit,
                ];
            }

            $minutesAway = $open->away_since_at->diffInMinutes($now);
            if ($minutesAway >= $awayLimit) {
                $closed = $this->autoClockOut($open, $awayLimit);

                return [
                    'action' => 'auto_clocked_out',
                    'clock_out_at' => AttendanceService::local($closed->clock_out_at)->format('H:i'),
                    'hours_worked' => $closed->hours_worked,
                ];
            }

            $open->save();

            return [
                'action' => 'away_counting',
                'away_since' => $open->away_since_at->toIso8601String(),
                'minutes_away' => $minutesAway,
                'auto_out_in_minutes' => max(0, $awayLimit - $minutesAway),
            ];
        }

        $open->save();

        return ['action' => 'on_shift', 'within_geofence' => $within];
    }

    /**
     * Auto-closes an open shift after the employee stayed away past COB for the configured minutes.
     * Per product rule: if they left within the grace window after shift end, clock_out_at is capped at shift end.
     */
    public function autoClockOut(AttendanceRecord $record, int $awayMinutes = 20): AttendanceRecord
    {
        $awaySince = $record->away_since_at ? Carbon::instance($record->away_since_at) : now();
        $scheduledEnd = $record->scheduled_end_at ? Carbon::instance($record->scheduled_end_at) : null;

        if ($scheduledEnd && $awaySince->lte($scheduledEnd->copy()->addMinutes($awayMinutes))) {
            $clockOutAt = $scheduledEnd->copy();
            $note = 'Auto-clocked out at shift end ('.AttendanceService::local($clockOutAt)->format('H:i').") after leaving site for {$awayMinutes} min.";
        } else {
            $clockOutAt = $awaySince->copy();
            $note = 'Auto-clocked out at '.AttendanceService::local($clockOutAt)->format('H:i')." after leaving site for {$awayMinutes} min.";
        }

        if ($clockOutAt->lte($record->clock_in_at)) {
            $clockOutAt = $awaySince->copy();
        }

        $record->fill([
            'clock_out_at' => $clockOutAt,
            'out_within_geofence' => false,
            'source' => 'auto_geofence_out',
            'auto_note' => $note,
        ]);
        $this->attendance->computeHours($record);
        $record->save();

        $employee = $record->employee;
        if ($employee) {
            $this->sendPromptOnce($employee, $record->work_date->toDateString(), 'auto_clock_out', [
                'title' => 'Clocked out automatically',
                'body' => "You left your work site for {$awayMinutes} min after shift end, so you were clocked out at ".AttendanceService::local($clockOutAt)->format('H:i').'.',
                'url' => '/portal',
                'tag' => 'zs-auto-out',
            ]);
        }

        return $record;
    }

    /**
     * Scheduler entry point: sends COB prompts and finalizes any expired 20-minute away timers.
     *
     * @return array{cob_prompts: int, auto_closed: int}
     */
    public function processAll(?CarbonInterface $at = null): array
    {
        $now = $at ? Carbon::instance($at) : now();
        $cobPrompts = 0;
        $autoClosed = 0;

        CompanyProfile::where('status', CompanyProfile::STATUS_APPROVED)
            ->where('attendance_enabled', true)
            ->get()
            ->each(function (CompanyProfile $company) use ($now, &$cobPrompts, &$autoClosed) {
                Tenant::run($company, function () use ($company, $now, &$cobPrompts, &$autoClosed) {
                    $awayLimit = max(1, (int) ($company->auto_clock_out_after_away_minutes ?? 20));
                    $openRecords = AttendanceRecord::with('employee', 'assignment.template', 'site')
                        ->whereNull('clock_out_at')
                        ->where('clock_in_at', '>=', $now->copy()->subHours((int) config('attendance.max_shift_hours', 20)))
                        ->get();

                    foreach ($openRecords as $record) {
                        $scheduledEnd = $record->scheduled_end_at;
                        if (! $scheduledEnd || $now->lt($scheduledEnd)) {
                            continue;
                        }

                        // Finalize any open record whose employee has been away >= awayLimit minutes.
                        if ($record->away_since_at && $record->away_since_at->diffInMinutes($now) >= $awayLimit) {
                            $this->autoClockOut($record, $awayLimit);
                            $autoClosed++;

                            continue;
                        }

                        // Send one COB prompt per shift when end-of-shift arrives.
                        if ($company->shift_prompts_enabled && $record->employee) {
                            $sent = $this->sendPromptOnce($record->employee, $record->work_date->toDateString(), 'cob_clock_out', [
                                'title' => 'End of shift — clock out?',
                                'body' => 'Your shift ended at '.AttendanceService::local($scheduledEnd)->format('H:i').'. Clock out now, or stay clocked in if you are still working.',
                                'url' => '/portal?action=clock-out',
                                'tag' => 'zs-clock-out',
                                'actions' => [['action' => 'clock-out', 'title' => 'Clock out']],
                            ]);
                            if ($sent) {
                                $cobPrompts++;
                            }
                        }
                    }
                });
            });

        return ['cob_prompts' => $cobPrompts, 'auto_closed' => $autoClosed];
    }

    /** @param array<string, mixed> $payload */
    private function sendPromptOnce(Employee $employee, string $workDate, string $promptType, array $payload): bool
    {
        $exists = AttendancePrompt::where('employee_id', $employee->id)
            ->whereDate('work_date', $workDate)
            ->where('prompt_type', $promptType)
            ->exists();

        if ($exists) {
            return false;
        }

        AttendancePrompt::create([
            'employee_id' => $employee->id,
            'work_date' => $workDate,
            'prompt_type' => $promptType,
            'sent_at' => now(),
        ]);

        $this->push->sendToUser($employee->user, $payload);

        return true;
    }
}
