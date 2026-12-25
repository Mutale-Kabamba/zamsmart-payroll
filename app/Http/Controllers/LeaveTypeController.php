<?php

namespace App\Http\Controllers;

use App\Models\LeaveType;
use App\Support\LeaveCalendar;
use App\Support\Tenant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LeaveTypeController extends Controller
{
    public function index(): View
    {
        LeaveType::ensureDefaultsSeeded();
        $year = (int) now()->format('Y');

        return view('admin.settings.leave-types', [
            'types' => LeaveType::orderBy('sort')->orderBy('name')->get(),
            'holidays' => LeaveCalendar::holidays($year),
            'year' => $year,
        ]);
    }

    public function update(Request $request, LeaveType $leaveType): RedirectResponse
    {
        $data = $this->validated($request);
        // Annual leave is earned through payroll; its code and accrual stay fixed.
        $leaveType->update([
            'name' => $data['name'],
            'days_per_year' => $leaveType->accrues ? $leaveType->days_per_year : ($data['days_per_year'] ?? null),
            'is_paid' => $request->boolean('is_paid'),
            'allow_negative' => $request->boolean('allow_negative'),
            'is_active' => $leaveType->code === 'annual' ? true : $request->boolean('is_active'),
        ]);

        return back()->with('success', "{$leaveType->name} updated.");
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $code = Str::slug($data['name'], '_');
        $request->merge(['code' => $code])->validate([
            'code' => [Rule::unique('leave_types', 'code')->where('company_profile_id', Tenant::id())],
        ], ['code.unique' => 'A leave type with that name already exists.']);

        LeaveType::create([
            'code' => Str::limit($code, 40, ''),
            'name' => $data['name'],
            'days_per_year' => $data['days_per_year'] ?? null,
            'is_paid' => $request->boolean('is_paid'),
            'accrues' => false,
            'allow_negative' => $request->boolean('allow_negative'),
            'sort' => 40,
        ]);

        return back()->with('success', "{$data['name']} added.");
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'days_per_year' => ['nullable', 'numeric', 'min:0', 'max:366'],
        ]);
    }
}
