<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\DisciplinaryRecord;
use App\Models\Employee;
use App\Support\Tenant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DisciplinaryController extends Controller
{
    public function index(Request $request): View
    {
        $employeeId = $request->integer('employee_id') ?: null;

        $records = DisciplinaryRecord::with(['employee', 'recorder'])
            ->when($employeeId, fn ($q) => $q->where('employee_id', $employeeId))
            ->latest('incident_date')
            ->latest('id')
            ->get();

        $employees = Employee::where('status', 'active')->orderBy('first_name')->orderBy('last_name')->get();

        return view('admin.disciplinary.index', [
            'records' => $records,
            'employees' => $employees,
            'selectedEmployeeId' => $employeeId,
            'actionTypes' => DisciplinaryRecord::ACTION_TYPES,
            'statuses' => DisciplinaryRecord::STATUSES,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'employee_id' => ['required', 'integer', Rule::exists('employees', 'id')->where('company_profile_id', Tenant::id())],
            'incident_date' => ['required', 'date'],
            'action_type' => ['required', Rule::in(array_keys(DisciplinaryRecord::ACTION_TYPES))],
            'summary' => ['required', 'string', 'max:255'],
            'details' => ['nullable', 'string', 'max:2000'],
            'unpaid_suspension_days' => ['nullable', 'integer', 'min:0', 'max:90'],
            'status' => ['nullable', Rule::in(array_keys(DisciplinaryRecord::STATUSES))],
        ]);

        $record = DisciplinaryRecord::create([
            'employee_id' => $data['employee_id'],
            'incident_date' => $data['incident_date'],
            'action_type' => $data['action_type'],
            'summary' => $data['summary'],
            'details' => $data['details'] ?? null,
            'unpaid_suspension_days' => (int) ($data['unpaid_suspension_days'] ?? 0),
            'status' => $data['status'] ?? 'open',
            'recorded_by' => Auth::id(),
        ]);

        ActivityLog::record('people', "Recorded {$record->actionLabel()} for {$record->employee->full_name}: {$record->summary}", route('disciplinary.index'));

        return back()->with('success', 'Disciplinary record saved.');
    }

    public function updateStatus(Request $request, DisciplinaryRecord $disciplinaryRecord): RedirectResponse
    {
        $status = $request->validate(['status' => ['required', Rule::in(array_keys(DisciplinaryRecord::STATUSES))]])['status'];
        $disciplinaryRecord->update(['status' => $status]);

        return back()->with('success', 'Status updated.');
    }

    public function destroy(DisciplinaryRecord $disciplinaryRecord): RedirectResponse
    {
        $disciplinaryRecord->delete();

        return back()->with('success', 'Disciplinary record deleted.');
    }
}
