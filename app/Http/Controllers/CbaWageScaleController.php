<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\CbaWageScale;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CbaWageScaleController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'cba_name' => ['required', 'string', 'max:150'],
            'sector_name' => ['nullable', 'string', 'max:100'],
            'grade_code' => ['required', 'string', 'max:50'],
            'grade_label' => ['required', 'string', 'max:150'],
            'monthly_minimum' => ['required', 'numeric', 'min:0'],
            'hourly_minimum' => ['nullable', 'numeric', 'min:0'],
            'effective_from' => ['nullable', 'date'],
            'effective_to' => ['nullable', 'date', 'after_or_equal:effective_from'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $scale = CbaWageScale::create([
            'cba_name' => $data['cba_name'],
            'sector_name' => $data['sector_name'] ?? null,
            'grade_code' => strtolower(trim($data['grade_code'])),
            'grade_label' => $data['grade_label'],
            'monthly_minimum' => $data['monthly_minimum'],
            'hourly_minimum' => $data['hourly_minimum'] ?? null,
            'effective_from' => $data['effective_from'] ?? null,
            'effective_to' => $data['effective_to'] ?? null,
            'notes' => $data['notes'] ?? null,
            'is_active' => true,
        ]);

        ActivityLog::record('rules', "Added CBA wage scale {$scale->cba_name} ({$scale->grade_label})", route('settings.index'));

        return back()->with('success', "CBA wage scale '{$scale->grade_label}' added.");
    }

    public function toggle(CbaWageScale $cbaWageScale): RedirectResponse
    {
        $cbaWageScale->update(['is_active' => ! $cbaWageScale->is_active]);

        return back()->with('success', "CBA wage scale '{$cbaWageScale->grade_label}' ".($cbaWageScale->is_active ? 'activated.' : 'deactivated.'));
    }

    public function destroy(CbaWageScale $cbaWageScale): RedirectResponse
    {
        $label = $cbaWageScale->grade_label;
        $cbaWageScale->delete();

        return back()->with('success', "CBA wage scale '{$label}' removed.");
    }
}
