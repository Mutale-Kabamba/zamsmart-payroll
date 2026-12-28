<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\Employee;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DepartmentController extends Controller
{
    public function index(): View
    {
        $departments = Department::query()->orderBy('name')->get();
        $staffCounts = Employee::query()
            ->where('status', 'active')
            ->whereNotNull('department')
            ->selectRaw('department, COUNT(*) as cnt')
            ->groupBy('department')
            ->pluck('cnt', 'department');

        $existingLower = $departments->pluck('name')->map(fn ($n) => mb_strtolower($n))->all();
        $availableStandards = collect(Department::STANDARDS)
            ->reject(fn ($code, $name) => in_array(mb_strtolower($name), $existingLower, true))
            ->all();

        return view('admin.settings.departments', compact('departments', 'staffCounts', 'availableStandards'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'code' => ['nullable', 'string', 'max:20'],
        ]);

        $name = trim($data['name']);
        $exists = Department::query()->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])->exists();
        if ($exists) {
            return back()->withErrors(['name' => "Department \"{$name}\" already exists."]);
        }

        Department::create([
            'name' => $name,
            'code' => filled($data['code'] ?? null) ? strtoupper(trim($data['code'])) : (Department::STANDARDS[$name] ?? null),
            'is_active' => true,
        ]);

        return back()->with('success', "Department \"{$name}\" added.");
    }

    public function addStandards(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'names' => ['nullable', 'array'],
            'names.*' => ['string', 'max:100'],
        ]);

        $requested = $data['names'] ?? array_keys(Department::STANDARDS);
        $added = 0;

        foreach ($requested as $name) {
            if (! array_key_exists($name, Department::STANDARDS)) {
                continue;
            }
            $exists = Department::query()->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])->exists();
            if (! $exists) {
                Department::create([
                    'name' => $name,
                    'code' => Department::STANDARDS[$name],
                    'is_active' => true,
                ]);
                $added++;
            }
        }

        return back()->with('success', $added > 0 ? "Added {$added} standard department(s)." : 'All selected departments are already added.');
    }

    public function toggle(Department $department): RedirectResponse
    {
        $department->update(['is_active' => ! $department->is_active]);

        return back()->with('success', "Department \"{$department->name}\" updated.");
    }

    public function destroy(Department $department): RedirectResponse
    {
        $name = $department->name;
        $department->delete();

        return back()->with('success', "Department \"{$name}\" removed.");
    }
}
