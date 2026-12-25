<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Employee;
use App\Models\ShiftAssignment;
use App\Models\ShiftSwap;
use App\Models\ShiftTemplate;
use App\Models\User;
use App\Models\WorkSchedule;
use App\Support\LeaveCalendar;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/** Rota generation from work schedules, publishing, and colleague shift swaps approved by HR. */
class RosterService
{
    /**
     * Draft (unpublished) shifts from $start for $weeks weeks, taken from each employee's work schedule
     * (or from $override for everyone ticked). Unpublished shifts in the range are replaced; published
     * ones are left alone. Public holidays get no shift unless $skipHolidays is false.
     *
     * @param  list<int>  $employeeIds
     * @return array{created: int, without_schedule: list<string>}
     */
    public function generate(array $employeeIds, ?WorkSchedule $override, ?int $siteId, string $start, int $weeks, bool $skipHolidays = true): array
    {
        $from = Carbon::parse($start)->startOfDay();
        $to = $from->copy()->addWeeks(max(1, min(8, $weeks)))->subDay();
        $employees = Employee::with('workSchedule')->whereIn('id', $employeeIds)->where('status', 'active')->get();
        if ($employees->isEmpty()) {
            throw new RuntimeException('Choose at least one active employee.');
        }
        if ($override && ! $override->is_active) {
            throw new RuntimeException('That work schedule is turned off.');
        }

        $default = WorkSchedule::companyDefault();
        $plans = $employees->mapWithKeys(fn (Employee $e) => [$e->id => $override ?? ($e->workSchedule?->is_active ? $e->workSchedule : $default)]);
        $without = $employees->filter(fn (Employee $e) => $plans[$e->id] === null)->map->full_name->values()->all();
        if (count($without) === $employees->count()) {
            throw new RuntimeException('None of them has a work schedule yet. Set one up under Settings → Working hours, or pick a schedule here.');
        }

        $created = DB::transaction(function () use ($employees, $plans, $siteId, $from, $to, $skipHolidays) {
            $ids = $employees->pluck('id');
            $published = ShiftAssignment::whereIn('employee_id', $ids)->whereNotNull('published_at')
                ->onDates($from->toDateString(), $to->toDateString())->get()
                ->map(fn ($a) => $a->employee_id.'|'.$a->work_date->toDateString())->flip();
            ShiftAssignment::whereIn('employee_id', $ids)->whereNull('published_at')
                ->onDates($from->toDateString(), $to->toDateString())->delete();

            $created = 0;
            foreach ($employees as $employee) {
                $schedule = $plans[$employee->id];
                if (! $schedule) {
                    continue;
                }
                for ($date = $from->copy(); $date->lte($to); $date->addDay()) {
                    $shift = $schedule->shiftOn($date, (int) $employee->schedule_offset);
                    if (! $shift || isset($published[$employee->id.'|'.$date->toDateString()])
                        || ($skipHolidays && LeaveCalendar::isHoliday($date))) {
                        continue;
                    }
                    ShiftAssignment::create([
                        'employee_id' => $employee->id,
                        'work_date' => $date->toDateString(),
                        'shift_template_id' => $shift->id,
                        'work_site_id' => $siteId,
                    ]);
                    $created++;
                }
            }

            return $created;
        });

        return ['created' => $created, 'without_schedule' => $without];
    }

    public function publish(string $from, string $to): int
    {
        $count = ShiftAssignment::whereNull('published_at')->onDates($from, $to)->update(['published_at' => now()]);
        ActivityLog::record('attendance', "Published {$count} shifts ".Carbon::parse($from)->format('d M').' – '.Carbon::parse($to)->format('d M'), route('attendance.roster', ['week' => $from]));

        return $count;
    }

    public function requestSwap(Employee $requester, ShiftAssignment $mine, Employee $colleague, ?ShiftAssignment $theirs, ?string $note): ShiftSwap
    {
        if ($mine->employee_id !== $requester->id || ! $mine->published_at || $mine->work_date->lt(today())) {
            throw new RuntimeException('Choose one of your upcoming published shifts.');
        }
        if ($colleague->id === $requester->id || $colleague->status !== 'active') {
            throw new RuntimeException('Choose an active colleague.');
        }
        if ($theirs && ($theirs->employee_id !== $colleague->id || ! $theirs->published_at || $theirs->work_date->lt(today()))) {
            throw new RuntimeException("That shift is not one of {$colleague->first_name}'s upcoming shifts.");
        }
        // Covering: the colleague must be free that day. Swapping: each must be free on the other's day.
        $clash = fn (int $employeeId, $date, ?int $except) => ShiftAssignment::where('employee_id', $employeeId)->whereDate('work_date', $date)->when($except, fn ($q) => $q->whereKeyNot($except))->exists();
        if ($clash($colleague->id, $mine->work_date, $theirs?->id) || ($theirs && $clash($requester->id, $theirs->work_date, $mine->id))) {
            throw new RuntimeException('One of you already has a shift on the other day.');
        }
        if (ShiftSwap::where('requester_assignment_id', $mine->id)->whereIn('status', ['pending', 'accepted'])->exists()) {
            throw new RuntimeException('You already asked to swap this shift.');
        }

        return ShiftSwap::create([
            'requester_assignment_id' => $mine->id,
            'colleague_id' => $colleague->id,
            'colleague_assignment_id' => $theirs?->id,
            'note' => $note,
        ]);
    }

    public function respond(ShiftSwap $swap, Employee $colleague, bool $accept): void
    {
        if ($swap->colleague_id !== $colleague->id || $swap->status !== 'pending') {
            throw new RuntimeException('This swap is no longer waiting for you.');
        }
        $swap->update(['status' => $accept ? 'accepted' : 'declined']);
    }

    public function decide(ShiftSwap $swap, bool $approve, User $by): void
    {
        if ($swap->status !== 'accepted') {
            throw new RuntimeException('Only swaps the colleague has agreed to can be decided.');
        }

        DB::transaction(function () use ($swap, $approve, $by) {
            if ($approve) {
                $mine = $swap->requesterAssignment()->lockForUpdate()->firstOrFail();
                $theirs = $swap->colleagueAssignment()->lockForUpdate()->first();
                $requesterId = $mine->employee_id;

                // The (employee, date) unique index refuses the swap if either person has since been given a shift that day.
                $mine->update(['employee_id' => $swap->colleague_id]);
                $theirs?->update(['employee_id' => $requesterId]);
            }
            $swap->update(['status' => $approve ? 'approved' : 'rejected', 'decided_by' => $by->id, 'decided_at' => now()]);
        });

        ActivityLog::record('attendance', ($approve ? 'Approved' : 'Rejected')." a shift swap with {$swap->colleague->full_name}", route('attendance.roster'));
    }
}
