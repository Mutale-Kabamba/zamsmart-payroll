<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Employee;
use App\Models\ShiftTemplate;
use App\Models\WorkSchedule;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Settings → Working hours: the shifts an employer uses and the work schedules built from them
 * (Mon–Fri, Mon–Sat half day, rotating 3 shifts…). Staff can look; only an Admin can change them.
 */
class WorkScheduleController extends Controller
{
    public function index(): View
    {
        $schedules = WorkSchedule::withCount(['employees' => fn ($q) => $q->where('status', 'active')])
            ->orderByDesc('is_active')->orderByDesc('is_default')->orderBy('name')->get();

        return view('admin.settings.working-hours', [
            'schedules' => $schedules,
            'shifts' => ShiftTemplate::orderByDesc('is_active')->orderBy('start_time')->get(),
            'presets' => config('attendance.presets'),
            'unassigned' => $schedules->firstWhere('is_default', true) ? 0
                : Employee::where('status', 'active')->where(fn ($q) => $q->whereNull('work_schedule_id')
                    ->orWhereNotIn('work_schedule_id', $schedules->where('is_active', true)->pluck('id')))->count(),
        ]);
    }

    public function edit(WorkSchedule $workSchedule): View
    {
        return view('admin.settings.work-schedule', [
            'schedule' => $workSchedule,
            'shifts' => ShiftTemplate::where(fn ($q) => $q->where('is_active', true)->orWhereIn('id', array_filter($workSchedule->days)))->orderBy('start_time')->get(),
            'employees' => Employee::with('workSchedule')->where('status', 'active')->orderBy('first_name')->get(),
        ]);
    }

    /** Create the shifts a starting point needs (with the hours typed in) and a schedule from them. */
    public function storePreset(Request $request): RedirectResponse
    {
        $presets = config('attendance.presets');
        $data = $request->validate([
            'preset' => ['required', Rule::in(array_keys($presets))],
            'name' => ['nullable', 'string', 'max:80'],
            'anchor_date' => ['nullable', 'date'],
            'shifts' => ['nullable', 'array'],
            'shifts.*.start' => ['required', 'date_format:H:i'],
            'shifts.*.end' => ['required', 'date_format:H:i'],
            'shifts.*.break' => ['nullable', 'integer', 'min:0', 'max:180'],
        ]);
        $preset = $presets[$data['preset']];

        $schedule = DB::transaction(function () use ($preset, $data) {
            $ids = [];
            foreach ($preset['shifts'] as $key => $default) {
                $typed = $data['shifts'][$key] ?? [];
                $attrs = [
                    'name' => $default['name'],
                    'start_time' => $typed['start'] ?? $default['start'],
                    'end_time' => $typed['end'] ?? $default['end'],
                    'break_minutes' => (int) ($typed['break'] ?? $default['break'] ?? 0),
                ];
                if ($attrs['start_time'] === $attrs['end_time']) {
                    throw ValidationException::withMessages(["shifts.{$key}.end" => "{$default['name']}: the start and end times are the same."]);
                }
                $ids[$key] = ShiftTemplate::firstOrCreate($attrs, [
                    'is_night' => (bool) ($default['night'] ?? false),
                    'is_half_day' => (bool) ($default['half_day'] ?? false),
                    'is_active' => true,
                ])->id;
            }

            return WorkSchedule::create([
                'name' => ($data['name'] ?? null) ?: $preset['label'],
                'kind' => $preset['kind'],
                'days' => array_map(fn ($key) => $key ? $ids[$key] : null, $preset['days']),
                'anchor_date' => $preset['kind'] === 'rotating' ? ($data['anchor_date'] ?? now()->startOfWeek()->toDateString()) : null,
                'is_default' => ! WorkSchedule::where('is_default', true)->where('is_active', true)->exists(),
                'is_active' => true,
            ]);
        });
        ActivityLog::record('settings', "Set up work schedule {$schedule->name}", route('settings.working-hours.edit', $schedule));

        return redirect()->route('settings.working-hours.edit', $schedule)
            ->with('success', "{$schedule->name} created. Check each day below, then choose who works it.");
    }

    public function update(Request $request, WorkSchedule $workSchedule): RedirectResponse
    {
        if ($request->has('toggle')) {
            $workSchedule->update(['is_active' => ! $workSchedule->is_active, 'is_default' => $workSchedule->is_active ? false : $workSchedule->is_default]);

            return back()->with('success', "{$workSchedule->name} turned ".($workSchedule->is_active ? 'on' : 'off').'.');
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'kind' => ['required', Rule::in(array_keys(WorkSchedule::KINDS))],
            'days' => ['required', 'array', 'min:2', 'max:'.WorkSchedule::MAX_CYCLE],
            'days.*' => ['nullable', 'integer'],
            'anchor_date' => ['nullable', 'required_if:kind,rotating', 'date'],
            'is_default' => ['nullable', 'boolean'],
        ], ['anchor_date.required_if' => 'Pick the date day 1 of the rotation falls on.']);

        $days = array_values(array_map(fn ($id) => $id ? (int) $id : null, $data['days']));
        if ($data['kind'] === 'weekly' && count($days) !== 7) {
            throw ValidationException::withMessages(['days' => 'A weekly schedule has 7 days, Monday to Sunday.']);
        }
        $used = array_unique(array_filter($days));
        if (count($used) === 0) {
            throw ValidationException::withMessages(['days' => 'Give at least one day a shift.']);
        }
        if (ShiftTemplate::whereIn('id', $used)->count() !== count($used)) {
            throw ValidationException::withMessages(['days' => 'Pick shifts from your own list.']);
        }

        DB::transaction(function () use ($workSchedule, $data, $days, $request) {
            if ($request->boolean('is_default')) {
                WorkSchedule::where('id', '!=', $workSchedule->id)->update(['is_default' => false]);
            }
            $workSchedule->update([
                'name' => $data['name'],
                'kind' => $data['kind'],
                'days' => $days,
                'anchor_date' => $data['kind'] === 'rotating' ? $data['anchor_date'] : null,
                'is_default' => $request->boolean('is_default'),
            ]);
            // Crew start days must stay inside a shorter cycle.
            Employee::where('work_schedule_id', $workSchedule->id)->where('schedule_offset', '>=', count($days))->update(['schedule_offset' => 0]);
        });
        ActivityLog::record('settings', "Updated work schedule {$workSchedule->name}", route('settings.working-hours.edit', $workSchedule));

        return back()->with('success', "{$workSchedule->name} saved. New rosters, leave and payroll runs follow it.");
    }

    /** Tick who works this schedule; on a rotation, which day of the cycle each person is on at day 1. */
    public function assign(Request $request, WorkSchedule $workSchedule): RedirectResponse
    {
        $data = $request->validate([
            'employees' => ['nullable', 'array'],
            'employees.*.on' => ['nullable', 'boolean'],
            'employees.*.start_day' => ['nullable', 'integer', 'min:1', 'max:'.$workSchedule->length()],
        ]);
        $rows = $data['employees'] ?? [];
        $count = 0;

        DB::transaction(function () use ($workSchedule, $rows, &$count) {
            foreach (Employee::where('status', 'active')->get() as $employee) {
                $row = $rows[$employee->id] ?? [];
                if (! empty($row['on'])) {
                    $employee->update([
                        'work_schedule_id' => $workSchedule->id,
                        'schedule_offset' => $workSchedule->isRotating() ? max(0, (int) ($row['start_day'] ?? 1) - 1) : 0,
                    ]);
                    $count++;
                } elseif ($employee->work_schedule_id === $workSchedule->id) {
                    $employee->update(['work_schedule_id' => null, 'schedule_offset' => 0]);
                }
            }
        });
        ActivityLog::record('settings', "{$count} ".($count === 1 ? 'person' : 'people')." on work schedule {$workSchedule->name}", route('settings.working-hours.edit', $workSchedule));

        return back()->with('success', "{$count} ".($count === 1 ? 'person works' : 'people work')." {$workSchedule->name}.");
    }

    public function storeShift(Request $request): RedirectResponse
    {
        $shift = ShiftTemplate::create($this->validateShift($request));

        return back()->with('success', "Shift {$shift->name} added.");
    }

    public function updateShift(Request $request, ShiftTemplate $shiftTemplate): RedirectResponse
    {
        $request->has('toggle')
            ? $shiftTemplate->update(['is_active' => ! $shiftTemplate->is_active])
            : $shiftTemplate->update($this->validateShift($request));

        return back()->with('success', "Shift {$shiftTemplate->name} updated.");
    }

    private function validateShift(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:60'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'different:start_time'],
            'break_minutes' => ['nullable', 'integer', 'min:0', 'max:180'],
            'break_start_time' => ['nullable', 'date_format:H:i'],
            'break_end_time' => ['nullable', 'date_format:H:i'],
            'break_is_paid' => ['nullable', 'boolean'],
            'min_hours_for_break' => ['nullable', 'numeric', 'min:0', 'max:16'],
            'is_night' => ['nullable', 'boolean'],
            'is_half_day' => ['nullable', 'boolean'],
        ]);

        return [
            ...$data,
            'break_minutes' => (int) ($data['break_minutes'] ?? 0),
            'break_start_time' => $data['break_start_time'] ?: null,
            'break_end_time' => $data['break_end_time'] ?: null,
            'break_is_paid' => $request->boolean('break_is_paid'),
            'min_hours_for_break' => isset($data['min_hours_for_break']) ? (float) $data['min_hours_for_break'] : 5.00,
            'is_night' => $request->boolean('is_night'),
            'is_half_day' => $request->boolean('is_half_day'),
        ];
    }
}
