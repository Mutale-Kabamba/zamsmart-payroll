<?php

namespace App\Http\Controllers;

use App\Support\Tenant;
use App\Models\DocumentRequirement;
use App\Models\PayComponent;
use App\Models\StatutoryRuleVersion;
use App\Services\MailTestService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function index(MailTestService $mail): View
    {
        return $this->company();
    }

    public function company(): View
    {
        $company = Tenant::company();
        $activeRule = StatutoryRuleVersion::activeForDate(now()->toDateString());

        return view('admin.settings.company', compact('company', 'activeRule'));
    }

    public function statutory(): View
    {
        $company = Tenant::company();
        $activeRule = StatutoryRuleVersion::activeForDate(now()->toDateString());
        $cbaScales = \App\Models\CbaWageScale::orderByDesc('is_active')->orderBy('cba_name')->orderBy('grade_code')->get();
        $wageSchedules = $activeRule ? $activeRule->wageSchedules() : \App\Support\StatutoryWageSchedule::defaults();

        return view('admin.settings.statutory', compact('company', 'activeRule', 'cbaScales', 'wageSchedules'));
    }

    public function components(): View
    {
        PayComponent::ensureDefaultsSeeded();
        $payComponents = PayComponent::orderBy('category')->orderBy('sort_order')->orderBy('name')->get();

        return view('admin.settings.components', compact('payComponents'));
    }

    public function documentRequirements(): View
    {
        DocumentRequirement::ensureDefaultsSeeded();
        $documentRequirements = DocumentRequirement::orderBy('sort_order')->orderBy('name')->get();

        return view('admin.settings.document-requirements', compact('documentRequirements'));
    }

    public function email(MailTestService $mail): View
    {
        $mailStatus = $mail->status();

        return view('admin.settings.email', compact('mailStatus'));
    }

    public function sendTestMail(Request $request, MailTestService $mail): RedirectResponse
    {
        $data = $request->validate([
            'test_email' => ['required', 'email', 'max:150'],
        ]);

        if ($error = $mail->send($data['test_email'])) {
            return back()->withInput()->withErrors(['test_email' => 'Test email failed: '.$error]);
        }

        $note = config('mail.default') === 'log' ? ' (written to the log only — MAIL_MAILER is set to log)' : '';

        return back()->with('success', "Test email sent to {$data['test_email']}{$note}.");
    }

    public function updateCompany(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'tpin' => ['nullable', 'string', 'max:50'],
            'napsa_employer_no' => ['nullable', 'string', 'max:50'],
            'nhima_employer_no' => ['nullable', 'string', 'max:50'],
            'wcfcb_rate' => ['required', 'numeric', 'min:0', 'max:1'],
            'sdl_applicable' => ['nullable', 'boolean'],
            'require_dual_approval' => ['nullable', 'boolean'],
            'enforce_minimum_wage_as' => ['nullable', 'in:blocker,warning'],
            'cba_name' => ['nullable', 'string', 'max:150'],
            'attendance_enabled' => ['nullable', 'boolean'],
            'attendance_daily_hours' => ['nullable', 'numeric', 'min:1', 'max:16'],
            'staff_no_prefix' => ['nullable', 'string', 'max:12', 'regex:/^[A-Za-z0-9\/\-_.]*$/'],
            'staff_no_next' => ['nullable', 'integer', 'min:1', 'max:9999999'],
            'pay_day' => ['required', 'integer', 'min:1', 'max:31'],
            'address' => ['nullable', 'string', 'max:255'],
            'town' => ['nullable', 'string', \Illuminate\Validation\Rule::in(\App\Support\ZambiaPlaces::towns())],
            'email' => ['nullable', 'email', 'max:150'],
            'phone' => ['nullable', 'string', 'max:40'],
            'bank_name' => ['nullable', 'string', 'max:100'],
            'bank_account_no' => ['nullable', 'string', 'max:60'],
        ]);

        $company = Tenant::company();
        $company->update(array_merge($data, [
            'sdl_applicable' => $request->boolean('sdl_applicable'),
            'require_dual_approval' => $request->boolean('require_dual_approval'),
            'enforce_minimum_wage_as' => $data['enforce_minimum_wage_as'] ?? $company->enforce_minimum_wage_as ?? 'blocker',
            'attendance_enabled' => $request->boolean('attendance_enabled'),
            'attendance_daily_hours' => $data['attendance_daily_hours'] ?? $company->attendance_daily_hours,
        ]));

        return back()->with('success', 'Company profile updated.');
    }

    public function storeComponent(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'code' => ['nullable', 'string', 'max:50'],
            'category' => ['required', 'in:earning,deduction'],
            'calculation_type' => ['required', 'in:fixed,percentage_basic,percentage_gross,rate_x_qty'],
            'default_value' => ['nullable', 'numeric', 'min:0'],
            'is_taxable' => ['nullable', 'boolean'],
            'is_pro_rata' => ['nullable', 'boolean'],
            'requires_consent' => ['nullable', 'boolean'],
        ]);

        $code = ! empty($data['code'])
            ? strtoupper(Str::slug($data['code'], '_'))
            : strtoupper(Str::slug($data['name'], '_'));

        if (PayComponent::where('code', $code)->exists()) {
            $code .= '_'.substr((string) time(), -4);
        }

        PayComponent::create([
            'code' => $code,
            'name' => $data['name'],
            'category' => $data['category'],
            'calculation_type' => $data['calculation_type'],
            'default_value' => (float) ($data['default_value'] ?? 0),
            'is_taxable' => $data['category'] === 'earning' ? $request->boolean('is_taxable', true) : false,
            'is_pro_rata' => $data['category'] === 'earning' ? $request->boolean('is_pro_rata', false) : false,
            'requires_consent' => $data['category'] === 'deduction' ? $request->boolean('requires_consent', true) : false,
            'is_active' => true,
            'sort_order' => (PayComponent::max('sort_order') ?? 100) + 10,
        ]);

        return back()->with('success', "Pay component '{$data['name']}' added to the catalog.");
    }

    public function toggleComponent(PayComponent $payComponent): RedirectResponse
    {
        $payComponent->update(['is_active' => ! $payComponent->is_active]);

        $state = $payComponent->is_active ? 'activated' : 'archived';

        return back()->with('success', "Pay component '{$payComponent->name}' {$state}.");
    }

    public function storeDocumentRequirement(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:140'],
            'description' => ['nullable', 'string', 'max:500'],
            'is_required' => ['nullable', 'boolean'],
            'has_expiry' => ['nullable', 'boolean'],
        ]);

        $code = strtoupper(Str::slug($data['name'], '_'));
        if (DocumentRequirement::where('code', $code)->exists()) {
            $code .= '_'.substr((string) time(), -4);
        }

        DocumentRequirement::create([
            'code' => $code,
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'is_required' => $request->boolean('is_required'),
            'has_expiry' => $request->boolean('has_expiry'),
            'is_active' => true,
            'sort_order' => (DocumentRequirement::max('sort_order') ?? 100) + 10,
        ]);

        return back()->with('success', "Document requirement '{$data['name']}' added.");
    }

    public function updateDocumentRequirement(Request $request, DocumentRequirement $documentRequirement): RedirectResponse|JsonResponse
    {
        if ($request->has('toggle_required')) {
            $documentRequirement->update(['is_required' => ! $documentRequirement->is_required]);
            $state = $documentRequirement->is_required ? 'marked Required' : 'marked Optional';

            return $this->requirementToggled($request, $documentRequirement, "Document requirement '{$documentRequirement->name}' {$state}.");
        }

        if ($request->has('toggle_expiry')) {
            $documentRequirement->update(['has_expiry' => ! $documentRequirement->has_expiry]);
            $state = $documentRequirement->has_expiry ? 'now tracks expiry dates' : 'no longer tracks expiry dates';

            return $this->requirementToggled($request, $documentRequirement, "Document requirement '{$documentRequirement->name}' {$state}.");
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:140'],
            'description' => ['nullable', 'string', 'max:500'],
            'is_required' => ['nullable', 'boolean'],
            'has_expiry' => ['nullable', 'boolean'],
        ]);

        $documentRequirement->update([
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'is_required' => $request->boolean('is_required'),
            'has_expiry' => $request->boolean('has_expiry'),
        ]);

        return back()->with('success', "Document requirement '{$documentRequirement->name}' updated.");
    }

    public function toggleDocumentRequirement(Request $request, DocumentRequirement $documentRequirement): RedirectResponse|JsonResponse
    {
        $documentRequirement->update(['is_active' => ! $documentRequirement->is_active]);

        $state = $documentRequirement->is_active ? 'activated' : 'archived';

        return $this->requirementToggled($request, $documentRequirement, "Document requirement '{$documentRequirement->name}' {$state}.");
    }

    /** The settings table toggles in place (JSON); without JavaScript the form posts and the page reloads. */
    private function requirementToggled(Request $request, DocumentRequirement $requirement, string $message): RedirectResponse|JsonResponse
    {
        if ($request->wantsJson()) {
            return response()->json([
                'is_required' => (bool) $requirement->is_required,
                'has_expiry' => (bool) $requirement->has_expiry,
                'is_active' => (bool) $requirement->is_active,
                'message' => $message,
            ]);
        }

        return back()->with('success', $message);
    }
}
