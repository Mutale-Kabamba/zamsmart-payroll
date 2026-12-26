<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\DocumentRequirement;
use App\Services\EmployeeImportService;
use App\Services\SmartTemplateBuilderService;
use App\Support\EmployeeFieldSetup;
use App\Support\Tenant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Employer onboarding & ongoing setup for:
 * 1) Which employee fields they collect (dynamically builds their Excel import template).
 * 2) Which documents they require employees to upload.
 */
class EmployeeSetupController extends Controller
{
    public function index(\Illuminate\Http\Request $request): View
    {
        $company = Tenant::company();
        abort_unless($company, 403);

        DocumentRequirement::ensureDefaultsSeeded();

        $tab = $request->query('tab', 'fields');
        if (! in_array($tab, ['fields', 'template', 'documents'], true)) {
            $tab = 'fields';
        }

        return view('admin.settings.onboarding', [
            'company' => $company,
            'tab' => $tab,
            'groups' => EmployeeFieldSetup::GROUPS,
            'allFields' => EmployeeFieldSetup::allFields($company),
            'customFields' => EmployeeFieldSetup::customFields($company),
            'templateFields' => EmployeeFieldSetup::templateFields($company),
            'presets' => EmployeeFieldSetup::presets(),
            'documentRequirements' => DocumentRequirement::withCount('employeeDocuments')->orderBy('sort_order')->orderBy('name')->get(),
        ]);
    }

    public function applyPreset(Request $request): RedirectResponse
    {
        $company = Tenant::company();
        abort_unless($company, 403);

        if ($company->template_locked_at) {
            return back()->withErrors(['template' => 'This template is locked. Ask an Employer Admin to unlock it before making changes.']);
        }

        $presetKey = (string) $request->input('preset');
        $presets = EmployeeFieldSetup::presets();
        abort_unless(isset($presets[$presetKey]), 404);

        $preset = $presets[$presetKey];
        $config = [];
        foreach (array_keys(EmployeeImportService::FIELDS) as $key) {
            $locked = in_array($key, EmployeeFieldSetup::LOCKED_FIELDS, true);
            $enabled = $locked || in_array($key, $preset['enabled'], true);
            $config[$key] = [
                'enabled' => $enabled,
                'required' => $locked || ($enabled && in_array($key, $preset['required'], true)),
                'label' => $preset['labels'][$key] ?? '',
            ];
        }

        $company->update([
            'employee_fields_config' => $config,
            'custom_employee_fields' => $preset['custom'],
        ]);

        return back()->with('success', "Applied '{$preset['label']}' template. Adjust any field below, then save.");
    }

    public function updateFields(Request $request): RedirectResponse
    {
        $company = Tenant::company();
        abort_unless($company, 403);

        if ($company->template_locked_at) {
            return back()->withErrors(['template' => 'This template is locked. Ask an Employer Admin to unlock it before making changes.']);
        }

        $rawFields = (array) $request->input('fields', []);
        $config = [];

        foreach (EmployeeImportService::FIELDS as $key => $meta) {
            $locked = in_array($key, EmployeeFieldSetup::LOCKED_FIELDS, true);
            $row = is_array($rawFields[$key] ?? null) ? $rawFields[$key] : [];
            $enabled = $locked || ! empty($row['enabled']);
            $required = $locked || ($enabled && ! empty($row['required']));
            $label = trim((string) ($row['label'] ?? ''));

            $config[$key] = [
                'enabled' => $enabled,
                'required' => $required,
                'label' => $label !== '' && $label !== $meta['label'] ? Str::limit($label, 60, '') : '',
            ];
        }

        $rawCustom = (array) $request->input('custom_fields', []);
        $custom = [];
        foreach ($rawCustom as $row) {
            if (! is_array($row)) {
                continue;
            }
            $label = trim((string) ($row['label'] ?? ''));
            if ($label === '') {
                continue;
            }
            $key = trim((string) ($row['key'] ?? '')) ?: Str::slug($label, '_');
            $custom[] = [
                'key' => Str::limit($key, 50, ''),
                'label' => Str::limit($label, 80, ''),
                'required' => ! empty($row['required']),
                'example' => Str::limit(trim((string) ($row['example'] ?? '')), 60, ''),
            ];
        }

        $company->update([
            'employee_fields_config' => $config,
            'custom_employee_fields' => $custom,
            'onboarding_completed_at' => $company->onboarding_completed_at ?? now(),
        ]);

        ActivityLog::record('settings', 'Updated employee data fields & Excel import template', route('settings.onboarding.index'));

        return back()->with('success', 'Employee fields saved! Your custom Excel import template is ready to download.');
    }

    /** Upload an existing Excel/CSV file to inspect its columns and detect missing mandatory/statutory fields. */
    public function analyzeTemplate(Request $request, SmartTemplateBuilderService $builder): View|RedirectResponse
    {
        $company = Tenant::company();
        abort_unless($company, 403);

        if ($company->template_locked_at) {
            return back()->withErrors(['template' => 'This template is locked. Ask an Employer Admin to unlock it before replacing it.']);
        }

        $request->validate([
            'template_file' => ['required', 'file', 'max:5120', 'mimes:xlsx,csv,txt'],
        ], [
            'template_file.mimes' => 'Upload an Excel (.xlsx) or CSV file.',
        ]);

        try {
            $analysis = $builder->analyzeFile($request->file('template_file'));
        } catch (\Throwable $e) {
            return back()->withErrors(['template_file' => $e->getMessage()]);
        }

        return view('admin.settings.template-review', [
            'company' => $company,
            'analysis' => $analysis,
        ]);
    }

    /** Confirm detected columns + ticked missing mandatory/statutory fields, build and lock the template. */
    public function buildTemplate(Request $request, SmartTemplateBuilderService $builder): RedirectResponse
    {
        $company = Tenant::company();
        abort_unless($company, 403);

        if ($company->template_locked_at) {
            return back()->withErrors(['template' => 'This template is locked. Ask an Employer Admin to unlock it before replacing it.']);
        }

        $matchedInput = (array) $request->input('matched', []);
        $customInput = (array) $request->input('custom', []);
        $addStatutory = array_values(array_intersect(
            (array) $request->input('add_statutory', []),
            SmartTemplateBuilderService::RECOMMENDED_STATUTORY,
        ));

        $builder->buildAndLock($company, $matchedInput, $customInput, $addStatutory, lock: true);

        ActivityLog::record('settings', 'Built and locked custom employee Excel template from uploaded spreadsheet', route('settings.onboarding.index', ['tab' => 'template']));

        return redirect()
            ->route('settings.onboarding.index', ['tab' => 'template'])
            ->with('success', 'Your custom Excel template has been built and locked in! Download it below or start importing employees.');
    }

    /** Admin-only unlock so the template can be revised later. */
    public function unlockTemplate(): RedirectResponse
    {
        $company = Tenant::company();
        abort_unless($company, 403);

        $company->update(['template_locked_at' => null]);
        ActivityLog::record('settings', 'Unlocked employee Excel template for editing', route('settings.onboarding.index', ['tab' => 'template']));

        return back()->with('success', 'Template unlocked. You can now edit fields or upload a new spreadsheet.');
    }
}
