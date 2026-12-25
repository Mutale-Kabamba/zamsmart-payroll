<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Employee;
use App\Models\ShiftAssignment;
use App\Models\ShiftSwap;
use App\Models\ShiftTemplate;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/** Rota generation from repeating patterns, publishing, and colleague shift swaps approved by HR. */
class RosterService
{
    /** @return list<string> D, N or O for each day */
    public function cycleFor(string $pattern, ?string $custom = null): ?array
    {
        if ($pattern === 'custom') {
            $cycle = str_split(strtoupper(preg_replace('/[^DNOdno]/', '', (string) $custom)));
            if (count($cycle) < 2 || count($cycle) > 28 || ! array_intersect(['D', 'N'], $cycle)) {
                throw new RuntimeException('Type the custom cycle as letters, e.g. DDNNOOOO (D day, N night, O off), 2 to 28 days.');
            }

            return $cycle;
        }
        if (! array_key_exists($pattern, config('attendance.patterns'))) {
            throw new RuntimeException('Unknown rota pattern.');
        }

        return config("attendance.patterns.{$pattern}.cycle");
    }

    /**
     * Draft (unpublished) shifts for the employees from $start for $weeks weeks.
     * Unpublished shifts in the range are replaced; published ones are left alone.
     *
     * @param  list<int>  $employeeIds
     * @return int shifts created
     */
    public function generate(array $employeeIds, string $pattern, ?string $custom, ShiftTemplate $day, ?ShiftTemplate $night, ?int $siteId, string $start, int $weeks): int
    {
        $cycle = $this->cycleFor($pattern, $custom);
        if ($cycle && in_array('N', $cycle, true) && ! $night) {
            throw new RuntimeException('This pattern has night shifts: choose a night shift template.');
        }
        $from = Carbon::parse($start)->startOfDay();
        $to = $from->copy()->addWeeks(max(1, min(8, $weeks)))->subDay();
        $employees = Employee::whereIn('id', $employeeIds)->where('status', 'active')->pluck('id');
        if ($employees->isEmpty()) {
            throw new RuntimeException('Choose at least one active employee.');
        }

        return DB::transaction(function () use ($employees, $cycle, $day, $night, $siteId, $from, $to) {
            $published = ShiftAssignment::whereIn('employee_id', $employees)->whereNotNull('published_at')
                ->onDates($from->toDateString(), $to->toDateString())->get()
                ->map(fn ($a) => $a->employee_id.'|'.$a->work_date->toDateString())->flip();
            ShiftAssignment::whereIn('employee_id', $employees)->whereNull('published_at')
                ->onDates($from->toDateString(), $to->toDateString())->delete();

            $created = 0;
            foreach ($employees as $employeeId) {
                for ($date = $from->copy(), $i = 0; $date->lte($to); $date->addDay(), $i++) {
                    $code = $cycle === null ? ($date->isWeekday() ? 'D' : 'O') : $cycle[$i % count($cycle)];
                    if ($code === 'O' || isset($published[$employeeId.'|'.$date->toDateString()])) {
                        continue;
                    }
                    ShiftAssignment::create([
                        'employee_id' => $employeeId,
                        'work_date' => $date->toDateString(),
                        'shift_template_id' => ($code === 'N' ? $night : $day)->id,
                        'work_site_id' => $siteId,
                    ]);
                    $created++;
                }
            }

            return $created;
        });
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
