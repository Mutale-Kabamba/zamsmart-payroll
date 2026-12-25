<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\AttendanceRecord;
use App\Models\Employee;
use App\Models\PayrollRun;
use App\Models\ShiftAssignment;
use App\Models\ShiftSwap;
use App\Models\ShiftTemplate;
use App\Models\WorkSite;
use App\Services\AttendanceService;
use App\Services\RosterService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;

/** HR side of the optional attendance module: today's board, corrections, rotas, swaps and set-up. */
class AttendanceController extends Controller
{
    public function __construct(private readonly AttendanceService $attendance, private readonly RosterService $roster) {}

    public function index(Request $request): View
    {
        $date = $this->dateParam($request->query('date'), AttendanceService::local(now()));
        $employees = Employee::where('status', 'active')->orderBy('first_name')->get();
        $assignments = ShiftAssignment::with('template', 'site')->whereDate('work_date', $date)->whereNotNull('published_at')->get()->keyBy('employee_id');
        $records = AttendanceRecord::with('site', 'editor')->whereDate('work_date', $date)->orderBy('clock_in_at')->get()->groupBy('employee_id');
        $onLeave = \App\Models\LeaveRequest::where('status', 'approved')->whereDate('start_date', '<=', $date)->whereDate('end_date', '>=', $date)->pluck('employee_id')->flip();

        $localToday = AttendanceService::local(now())->toDateString();
        $isToday = $date->toDateString() === $localToday;
        $rows = $employees->map(function (Employee $e) use ($assignments, $records, $onLeave, $date, $isToday, $localToday) {
            $shift = $assignments->get($e->id);
            $recs = $records->get($e->id, collect());
            $status = match (true) {
                $recs->contains(fn ($r) => $r->isOpen()) => 'on_shift',
                $recs->isNotEmpty() => 'done',
                $onLeave->has($e->id) => 'leave',
                $shift && $isToday && now()->lt($shift->template->windowOn($date)[0]) => 'due',
                $shift !== null && $date->toDateString() <= $localToday => 'missing',
                $shift !== null => 'due',
                default => 'off',
            };

            return ['employee' => $e, 'shift' => $shift, 'records' => $recs, 'status' => $status];
        })->filter(fn ($r) => $r['status'] !== 'off' || $r['records']->isNotEmpty())->values();

        return view('admin.attendance.index', [
            'date' => $date,
            'rows' => $rows,
            'counts' => $rows->countBy('status'),
            'flagged' => $records->flatten()->filter->isFlagged()->count(),
            'allEmployees' => $employees,
        ]);
    }

    public function correct(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'record_id' => ['nullable', 'integer'],
            'employee_id' => ['required', 'integer'],
            'clock_in' => ['required', 'date', 'before_or_equal:'.AttendanceService::local(now())->format('Y-m-d H:i:s')],
            'clock_out' => ['nullable', 'date', 'after:clock_in', 'before_or_equal:'.AttendanceService::local(now())->format('Y-m-d H:i:s')],
            'reason' => ['required', 'string', 'min:4', 'max:255'],
        ]);
        $employee = Employee::findOrFail($data['employee_id']);
        $record = ($data['record_id'] ?? null) ? AttendanceRecord::where('employee_id', $employee->id)->findOrFail($data['record_id']) : null;

        try {
            $record = $this->attendance->correct($record, $employee, $data['clock_in'], $data['clock_out'] ?? null, $data['reason'], $request->user());
        } catch (RuntimeException $e) {
            return back()->withErrors(['attendance' => $e->getMessage()])->withInput();
        }

        return redirect()->route('attendance.index', ['date' => $record->work_date->toDateString()])->with('success', "Attendance saved for {$employee->full_name}.");
    }

    public function roster(Request $request): View
    {
        $week = $this->dateParam($request->query('week'), today())->startOfWeek();
        $days = collect(range(0, 6))->map(fn ($i) => $week->copy()->addDays($i));
        $employees = Employee::where('status', 'active')->orderBy('first_name')->get();
        $shifts = ShiftAssignment::with('template')->onDates($week->toDateString(), $week->copy()->endOfWeek()->toDateString())->get()
            ->groupBy(fn ($a) => $a->employee_id.'|'.$a->work_date->toDateString());

        return view('admin.attendance.roster', [
            'week' => $week,
            'days' => $days,
            'employees' => $employees,
            'shifts' => $shifts,
            'unpublished' => ShiftAssignment::whereNull('published_at')->where('work_date', '>=', today()->toDateString())->count(),
            'templates' => ShiftTemplate::where('is_active', true)->orderBy('start_time')->get(),
            'sites' => WorkSite::where('is_active', true)->orderBy('name')->get(),
            'patterns' => config('attendance.patterns'),
            'swaps' => ShiftSwap::with('requesterAssignment.employee', 'requesterAssignment.template', 'colleagueAssignment.template', 'colleague')
                ->where('status', 'accepted')->oldest()->get(),
        ]);
    }

    public function generate(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'employee_ids' => ['required', 'array', 'min:1'],
            'employee_ids.*' => ['integer'],
            'pattern' => ['required', Rule::in(array_keys(config('attendance.patterns')))],
            'custom_cycle' => ['nullable', 'string', 'max:40'],
            'day_template_id' => ['required', 'integer'],
            'night_template_id' => ['nullable', 'integer'],
            'work_site_id' => ['nullable', 'integer'],
            'start_date' => ['required', 'date', 'after_or_equal:today'],
            'weeks' => ['required', 'integer', 'in:1,2,4,8'],
        ]);

        // Looked up outside the try: another employer's ids are a 404, not a form error.
        $day = ShiftTemplate::findOrFail($data['day_template_id']);
        $night = isset($data['night_template_id']) ? ShiftTemplate::findOrFail($data['night_template_id']) : null;
        $siteId = isset($data['work_site_id']) ? WorkSite::findOrFail($data['work_site_id'])->id : null;

        try {
            $created = $this->roster->generate(
                $data['employee_ids'], $data['pattern'], $data['custom_cycle'] ?? null,
                $day, $night, $siteId, $data['start_date'], (int) $data['weeks'],
            );
        } catch (RuntimeException $e) {
            return back()->withErrors(['roster' => $e->getMessage()])->withInput();
        }

        return redirect()->route('attendance.roster', ['week' => $data['start_date']])
            ->with('success', "{$created} draft shifts added. Check them, then publish so staff can see them.");
    }

    public function publish(Request $request): RedirectResponse
    {
        $data = $request->validate(['from' => ['required', 'date'], 'weeks' => ['required', 'integer', 'in:1,4']]);
        $from = Carbon::parse($data['from'])->startOfWeek();
        $count = $this->roster->publish($from->toDateString(), $from->copy()->addWeeks((int) $data['weeks'])->subDay()->toDateString());

        return back()->with('success', "Published {$count} ".($count === 1 ? 'shift' : 'shifts').'. Staff now see them in their portal.');
    }

    public function decideSwap(Request $request, ShiftSwap $swap): RedirectResponse
    {
        $request->validate(['decision' => ['required', 'in:approve,reject']]);

        try {
            $this->roster->decide($swap, $request->input('decision') === 'approve', $request->user());
        } catch (RuntimeException|\Illuminate\Database\QueryException $e) {
            return back()->withErrors(['roster' => $e instanceof RuntimeException ? $e->getMessage() : 'One of them now has another shift that day, so the swap cannot be made.']);
        }

        return back()->with('success', 'Swap '.($request->input('decision') === 'approve' ? 'approved; the rota is updated.' : 'rejected.'));
    }

    public function setup(): View
    {
        return view('admin.attendance.setup', [
            'sites' => WorkSite::orderByDesc('is_active')->orderBy('name')->get(),
            'templates' => ShiftTemplate::orderByDesc('is_active')->orderBy('start_time')->get(),
        ]);
    }

    public function storeSite(Request $request): RedirectResponse
    {
        $site = WorkSite::create($this->validateSite($request));
        ActivityLog::record('attendance', "Added work site {$site->name}", route('attendance.setup'));

        return back()->with('success', "{$site->name} added.");
    }

    public function updateSite(Request $request, WorkSite $site): RedirectResponse
    {
        $request->has('toggle')
            ? $site->update(['is_active' => ! $site->is_active])
            : $site->update($this->validateSite($request));

        return back()->with('success', "{$site->name} updated.");
    }

    public function storeTemplate(Request $request): RedirectResponse
    {
        $template = ShiftTemplate::create($this->validateTemplate($request));

        return back()->with('success', "Shift {$template->name} added.");
    }

    public function updateTemplate(Request $request, ShiftTemplate $template): RedirectResponse
    {
        $request->has('toggle')
            ? $template->update(['is_active' => ! $template->is_active])
            : $template->update($this->validateTemplate($request));

        return back()->with('success', "Shift {$template->name} updated.");
    }

    public function pull(Request $request, PayrollRun $payrollRun): RedirectResponse
    {
        try {
            $result = $this->attendance->pullIntoRun($payrollRun, $request->user());
        } catch (RuntimeException $e) {
            return back()->withErrors(['attendance' => $e->getMessage()]);
        }

        return back()->with('success', "Attendance pulled in for {$result['updated']} ".($result['updated'] === 1 ? 'person' : 'people')
            .($result['skipped'] ? " ({$result['skipped']} had no attendance this month and were left as they were)" : '').'. Overtime, missed shifts and night allowance are recalculated.');
    }

    private function validateSite(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'town' => ['nullable', 'string', \Illuminate\Validation\Rule::in(\App\Support\ZambiaPlaces::towns())],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'radius_m' => ['required', 'integer', 'min:25', 'max:5000'],
        ]);
    }

    private function validateTemplate(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:60'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'different:start_time'],
            'break_minutes' => ['nullable', 'integer', 'min:0', 'max:180'],
            'is_night' => ['nullable', 'boolean'],
        ]);

        return [...$data, 'break_minutes' => (int) ($data['break_minutes'] ?? 0), 'is_night' => $request->boolean('is_night')];
    }

    private function dateParam(?string $value, Carbon $default): Carbon
    {
        try {
            return $value ? Carbon::parse($value)->startOfDay() : $default->copy()->startOfDay();
        } catch (\Throwable) {
            return $default->copy()->startOfDay();
        }
    }
}
