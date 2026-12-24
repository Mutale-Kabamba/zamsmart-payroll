<?php

namespace App\Http\Controllers;

use App\Models\CompanyProfile;
use App\Models\StatutoryRuleVersion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function index(): View
    {
        $company = CompanyProfile::current();
        $ruleVersions = StatutoryRuleVersion::orderByDesc('effective_from')->get();
        $activeRule = $ruleVersions->first();

        return view('admin.settings.index', compact('company', 'ruleVersions', 'activeRule'));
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
            'paye_bands_json' => ['required', 'json'],
            'minimum_wages_json' => ['required', 'json'],
        ]);

        $statutoryRuleVersion->update([
            'name' => $data['name'],
            'napsa_employee_rate' => $data['napsa_employee_rate'],
            'napsa_employer_rate' => $data['napsa_employer_rate'],
            'napsa_insurable_ceiling' => $data['napsa_insurable_ceiling'],
            'napsa_max_employee_contribution' => $data['napsa_max_employee_contribution'],
            'nhima_employee_rate' => $data['nhima_employee_rate'],
            'nhima_employer_rate' => $data['nhima_employer_rate'],
            'sdl_rate' => $data['sdl_rate'],
            'paye_bands' => json_decode($data['paye_bands_json'], true),
            'minimum_wages' => json_decode($data['minimum_wages_json'], true),
        ]);

        return back()->with('success', 'Zambia statutory rules updated.');
    }
}
