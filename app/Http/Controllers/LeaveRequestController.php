<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\LeaveLedgerEntry;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Services\LeaveService;
use App\Support\LeaveCalendar;
use App\Support\Tenant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;

class LeaveRequestController extends Controller
{
    public function __construct(private readonly LeaveService $leave) {}

    public function index(Request $request): View
    {
        $types = LeaveType::forCompany();
        $employees = Employee::with('workSchedule')->where('status', 'active')->orderBy('first_name')->get();
        $status = in_array($request->query('status'), ['pending', 'approved', 'rejected', 'cancelled'], true) ? $request->query('status') : null;

        $requests = LeaveRequest::with(['employee', 'reviewer'])
            ->when($status, fn ($q) => $q->where('status', $status))
            ->orderByRaw("CASE status WHEN 'pending' THEN 0 ELSE 1 END")
            ->latest()
            ->limit(200)
            ->get();

        $year = (int) now()->format('Y');

        return view('admin.leave.index', [
            'requests' => $requests,
            'status' => $status,
            'types' => $types,
            'typeNames' => $types->pluck('name', 'code'),
            'employees' => $employees,
            'balances' => $employees->mapWithKeys(fn (Employee $e) => [$e->id => $this->leave->balances($e, $year)]),
            'holidays' => LeaveCalendar::holidays($year),
            'year' => $year,
            'pendingCount' => LeaveRequest::where('status', 'pending')->count(),
        ]);
    }

    /** HR records leave on an employee's behalf (e.g. sick leave phoned in), optionally approving it at once. */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'employee_id' => ['required', 'integer', Rule::exists('employees', 'id')->where('company_profile_id', Tenant::id())],
            'leave_type' => ['required', 'string', 'max:40'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'half_day' => ['nullable', 'boolean'],
            'reason' => ['nullable', 'string', 'max:500'],
            'approve' => ['nullable', 'boolean'],
        ]);

        try {
            $leave = $this->leave->request(Employee::findOrFail($data['employee_id']), [
                ...$data, 'half_day' => $request->boolean('half_day'), 'approve' => $request->boolean('approve'),
            ], $request->user());
        } catch (RuntimeException $e) {
            return back()->withErrors(['leave' => $e->getMessage()])->withInput();
        }

        return back()->with('success', rtrim(rtrim(number_format($leave->days, 1), '0'), '.').' working '.($leave->days == 1.0 ? 'day' : 'days')
            .' of leave '.($leave->status === 'approved' ? 'recorded and approved.' : 'recorded and waiting for approval.'));
    }

    public function decide(Request $request, LeaveRequest $leaveRequest): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:approved,rejected'],
            'review_note' => ['nullable', 'string', 'max:400'],
        ]);

        try {
            $data['status'] === 'approved'
                ? $this->leave->approve($leaveRequest, $request->user(), $data['review_note'] ?? null)
                : $this->leave->reject($leaveRequest, $request->user(), $data['review_note'] ?? null);
        } catch (RuntimeException $e) {
            return back()->withErrors(['leave' => $e->getMessage()]);
        }

        return back()->with('success', "Leave request {$data['status']}.");
    }

    public function cancel(Request $request, LeaveRequest $leaveRequest): RedirectResponse
    {
        try {
            $this->leave->cancel($leaveRequest, $request->user());
        } catch (RuntimeException $e) {
            return back()->withErrors(['leave' => $e->getMessage()]);
        }

        return back()->with('success', 'Leave cancelled.');
    }

    public function ledger(Employee $employee): View
    {
        return view('admin.leave.ledger', [
            'employee' => $employee,
            'entries' => LeaveLedgerEntry::with('recorder')->where('employee_id', $employee->id)->latest('id')->limit(300)->get(),
            'balances' => $this->leave->balances($employee),
            'typeNames' => LeaveType::forCompany()->pluck('name', 'code'),
        ]);
    }
}
