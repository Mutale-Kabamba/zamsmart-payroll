<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\AttendanceApology;
use App\Models\AttendanceRecord;
use App\Models\Employee;
use App\Models\PayrollRun;
use App\Models\ShiftAssignment;
use App\Models\ShiftSwap;
use App\Models\WorkSchedule;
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
        $employees = Employee::with('workSchedule')->where('status', 'active')->orderBy('first_name')->get();
        $shifts = ShiftAssignment::with('template')->onDates($week->toDateString(), $week->copy()->endOfWeek()->toDateString())->get()
            ->groupBy(fn ($a) => $a->employee_id.'|'.$a->work_date->toDateString());

        return view('admin.attendance.roster', [
            'week' => $week,
            'days' => $days,
            'employees' => $employees,
            'shifts' => $shifts,
            'unpublished' => ShiftAssignment::whereNull('published_at')->where('work_date', '>=', today()->toDateString())->count(),
            'schedules' => WorkSchedule::where('is_active', true)->orderByDesc('is_default')->orderBy('name')->get(),
            'sites' => WorkSite::where('is_active', true)->orderBy('name')->get(),
            'swaps' => ShiftSwap::with('requesterAssignment.employee', 'requesterAssignment.template', 'colleagueAssignment.template', 'colleague')
                ->where('status', 'accepted')->oldest()->get(),
        ]);
    }

    public function generate(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'employee_ids' => ['required', 'array', 'min:1'],
            'employee_ids.*' => ['integer'],
            'work_schedule_id' => ['nullable', 'integer'],
            'work_site_id' => ['nullable', 'integer'],
            'start_date' => ['required', 'date', 'after_or_equal:today'],
            'weeks' => ['required', 'integer', 'in:1,2,4,8'],
            'include_holidays' => ['nullable', 'boolean'],
        ]);

        // Looked up outside the try: another employer's ids are a 404, not a form error.
        $override = isset($data['work_schedule_id']) ? WorkSchedule::findOrFail($data['work_schedule_id']) : null;
        $siteId = isset($data['work_site_id']) ? WorkSite::findOrFail($data['work_site_id'])->id : null;

        try {
            $result = $this->roster->generate(
                $data['employee_ids'], $override, $siteId, $data['start_date'], (int) $data['weeks'], ! $request->boolean('include_holidays'),
            );
        } catch (RuntimeException $e) {
            return back()->withErrors(['roster' => $e->getMessage()])->withInput();
        }

        $message = "{$result['created']} draft shifts added. Check them, then publish so staff can see them.";
        if ($result['without_schedule']) {
            $message .= ' No work schedule yet, so skipped: '.implode(', ', $result['without_schedule']).'.';
        }

        return redirect()->route('attendance.roster', ['week' => $data['start_date']])->with('success', $message);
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
            'schedules' => WorkSchedule::where('is_active', true)->orderByDesc('is_default')->orderBy('name')->get(),
            'company' => \App\Support\Tenant::company(),
        ]);
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $company = \App\Support\Tenant::company();
        abort_unless($company, 403);

        $data = $request->validate([
            'require_geofence_clock_in' => ['nullable', 'boolean'],
            'auto_clock_out_after_away_minutes' => ['required', 'integer', 'min:5', 'max:180'],
            'geofence_max_accuracy_m' => ['required', 'integer', 'min:25', 'max:1000'],
            'shift_prompts_enabled' => ['nullable', 'boolean'],
        ]);

        $company->update([
            'require_geofence_clock_in' => $request->boolean('require_geofence_clock_in'),
            'auto_clock_out_after_away_minutes' => (int) $data['auto_clock_out_after_away_minutes'],
            'geofence_max_accuracy_m' => (int) $data['geofence_max_accuracy_m'],
            'shift_prompts_enabled' => $request->boolean('shift_prompts_enabled'),
        ]);

        ActivityLog::record('attendance', 'Updated smart attendance settings', route('attendance.setup'));

        return back()->with('success', 'Smart attendance settings saved.');
    }

    public function apologies(Request $request): View
    {
        $status = $request->query('status', 'pending');
        $query = AttendanceApology::with('employee', 'decider')->latest('work_date')->latest();
        if (in_array($status, ['pending', 'approved', 'declined'], true)) {
            $query->where('status', $status);
        }

        return view('admin.attendance.apologies', [
            'apologies' => $query->paginate(30),
            'status' => $status,
            'pendingCount' => AttendanceApology::where('status', 'pending')->count(),
        ]);
    }

    public function decideApology(Request $request, AttendanceApology $apology): RedirectResponse
    {
        $data = $request->validate([
            'decision' => ['required', 'in:approve,decline'],
            'decision_note' => ['nullable', 'string', 'max:255'],
        ]);

        $approved = $data['decision'] === 'approve';
        $apology->update([
            'status' => $approved ? 'approved' : 'declined',
            'decided_by' => $request->user()->id,
            'decided_at' => now(),
            'decision_note' => $data['decision_note'] ?? null,
        ]);

        ActivityLog::record(
            'attendance',
            ($approved ? 'Approved' : 'Declined')." {$apology->typeLabel()} apology for {$apology->employee->full_name} ({$apology->work_date->format('d M')})",
            route('attendance.apologies.index'),
        );

        return back()->with('success', 'Apology '.($approved ? 'approved.' : 'declined.'));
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

    private function dateParam(?string $value, Carbon $default): Carbon
    {
        try {
            return $value ? Carbon::parse($value)->startOfDay() : $default->copy()->startOfDay();
        } catch (\Throwable) {
            return $default->copy()->startOfDay();
        }
    }
}
