<?php

namespace App\Http\Controllers;

use App\Models\CompanyProfile;
use App\Models\DocumentRequirement;
use App\Models\PayComponent;
use App\Models\StatutoryRuleVersion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function index(): View
    {
        PayComponent::ensureDefaultsSeeded();
        DocumentRequirement::ensureDefaultsSeeded();

        $company = CompanyProfile::current();
        $ruleVersions = StatutoryRuleVersion::orderByDesc('effective_from')->get();
        $activeRule = $ruleVersions->first();
        $payComponents = PayComponent::orderBy('category')->orderBy('sort_order')->orderBy('name')->get();
        $documentRequirements = DocumentRequirement::orderBy('sort_order')->orderBy('name')->get();

        return view('admin.settings.index', compact('company', 'ruleVersions', 'activeRule', 'payComponents', 'documentRequirements'));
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
            'pay_day' => ['required', 'integer', 'min:1', 'max:31'],
            'address' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:150'],
            'phone' => ['nullable', 'string', 'max:40'],
            'bank_name' => ['nullable', 'string', 'max:100'],
            'bank_account_no' => ['nullable', 'string', 'max:60'],
        ]);

        $company = CompanyProfile::current();
        $company->update(array_merge($data, [
            'sdl_applicable' => $request->boolean('sdl_applicable'),
        ]));

        return back()->with('success', 'Company profile updated.');
    }

    public function updateStatutory(Request $request, StatutoryRuleVersion $statutoryRuleVersion): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'napsa_employee_rate' => ['required', 'numeric', 'min:0', 'max:0.5'],
            'napsa_employer_rate' => ['required', 'numeric', 'min:0', 'max:0.5'],
            'napsa_insurable_ceiling' => ['required', 'numeric', 'min:0'],
            'napsa_max_employee_contribution' => ['required', 'numeric', 'min:0'],
            'nhima_employee_rate' => ['required', 'numeric', 'min:0', 'max:0.5'],
            'nhima_employer_rate' => ['required', 'numeric', 'min:0', 'max:0.5'],
            'sdl_rate' => ['required', 'numeric', 'min:0', 'max:0.2'],
            'paye_bands' => ['nullable', 'array'],
            'paye_bands.*.min' => ['required_with:paye_bands', 'numeric', 'min:0'],
            'paye_bands.*.max' => ['nullable', 'numeric', 'min:0'],
            'paye_bands.*.rate_percent' => ['required_with:paye_bands', 'numeric', 'min:0', 'max:100'],
            'minimum_wages' => ['nullable', 'array'],
            'minimum_wages.*.category' => ['required_with:minimum_wages', 'string', 'max:50'],
            'minimum_wages.*.amount' => ['required_with:minimum_wages', 'numeric', 'min:0'],
            'paye_bands_json' => ['nullable', 'json'],
            'minimum_wages_json' => ['nullable', 'json'],
        ]);

        if (! empty($data['paye_bands'])) {
            $payeBands = collect($data['paye_bands'])
                ->map(fn ($band) => [
                    'min' => (float) $band['min'],
                    'max' => ($band['max'] === '' || $band['max'] === null) ? null : (float) $band['max'],
                    'rate' => round(((float) $band['rate_percent']) / 100, 4),
                ])
                ->sortBy('min')
                ->values()
                ->all();
        } elseif (! empty($data['paye_bands_json'])) {
            $payeBands = json_decode($data['paye_bands_json'], true);
        } else {
            $payeBands = $statutoryRuleVersion->paye_bands ?? [];
        }

        if (array_key_exists('minimum_wages', $data) && is_array($data['minimum_wages'])) {
            $minimumWages = [];
            foreach ($data['minimum_wages'] as $row) {
                $key = strtolower(trim((string) ($row['category'] ?? '')));
                if ($key !== '') {
                    $minimumWages[$key] = (float) ($row['amount'] ?? 0);
                }
            }
        } elseif (! empty($data['minimum_wages_json'])) {
            $minimumWages = json_decode($data['minimum_wages_json'], true);
        } else {
            $minimumWages = $statutoryRuleVersion->minimum_wages ?? [];
        }

        $statutoryRuleVersion->update([
            'name' => $data['name'],
            'napsa_employee_rate' => $data['napsa_employee_rate'],
            'napsa_employer_rate' => $data['napsa_employer_rate'],
            'napsa_insurable_ceiling' => $data['napsa_insurable_ceiling'],
            'napsa_max_employee_contribution' => $data['napsa_max_employee_contribution'],
            'nhima_employee_rate' => $data['nhima_employee_rate'],
            'nhima_employer_rate' => $data['nhima_employer_rate'],
            'sdl_rate' => $data['sdl_rate'],
            'paye_bands' => $payeBands,
            'minimum_wages' => $minimumWages,
        ]);

        return back()->with('success', 'Zambia statutory rules updated.');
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
            'is_required' => $request->boolean('is_required', true),
            'has_expiry' => $request->boolean('has_expiry', false),
            'is_active' => true,
            'sort_order' => (DocumentRequirement::max('sort_order') ?? 100) + 10,
        ]);

        return back()->with('success', "Document requirement '{$data['name']}' added.");
    }

    public function toggleDocumentRequirement(DocumentRequirement $documentRequirement): RedirectResponse
    {
        $documentRequirement->update(['is_active' => ! $documentRequirement->is_active]);

        $state = $documentRequirement->is_active ? 'activated' : 'archived';

        return back()->with('success', "Document requirement '{$documentRequirement->name}' {$state}.");
    }
}
