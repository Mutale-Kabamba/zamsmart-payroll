<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\StatutoryRuleVersion;
use Database\Seeders\StatutoryRulesSeeder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * National statutory rates (PAYE, NAPSA, NHIMA, minimum wages), shared by every employer.
 * Maintained only by the ZamSmart Super Admin.
 */
class StatutoryRuleController extends Controller
{
    public function index(Request $request): View
    {
        $ruleVersions = StatutoryRuleVersion::orderByDesc('effective_from')->get();
        // The version in force today; ?rule={id} opens another version (e.g. next year's) for editing.
        $currentRule = StatutoryRuleVersion::activeForDate(now()->toDateString());
        $activeRule = ($request->filled('rule') ? $ruleVersions->firstWhere('id', (int) $request->query('rule')) : null)
            ?? $currentRule;

        return view('platform.statutory-rules', compact('ruleVersions', 'currentRule', 'activeRule'));
    }

    /** Installs the official Zambian rule sets that are missing (never overwrites edited rates). */
    public function installDefaults(): RedirectResponse
    {
        $created = (new StatutoryRulesSeeder)->run();

        if ($created) {
            ActivityLog::record('rules', "Installed {$created} default Zambian rule ".str('set')->plural($created), route('platform.statutory-rules.index'));
        }

        return redirect()->route('platform.statutory-rules.index')->with('success', $created
            ? "Default Zambian rule sets installed ({$created}). Review the rates before employers run payroll."
            : 'The default Zambian rule sets are already installed.');
    }

    public function update(Request $request, StatutoryRuleVersion $statutoryRuleVersion): RedirectResponse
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
            'wht_rate' => ['nullable', 'numeric', 'min:0', 'max:0.5'],
            'wht_rate_non_resident' => ['nullable', 'numeric', 'min:0', 'max:0.5'],
            'standard_monthly_hours' => ['nullable', 'numeric', 'min:1', 'max:300'],
            'shop_standard_monthly_hours' => ['nullable', 'numeric', 'min:1', 'max:300'],
            'night_shift_multiplier' => ['nullable', 'numeric', 'min:0', 'max:2'],
            'filing_due_days' => ['nullable', 'array'],
            'filing_due_days.*' => ['nullable', 'integer', 'min:1', 'max:28'],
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
            'wht_rate' => $data['wht_rate'] ?? $statutoryRuleVersion->wht_rate,
            'wht_rate_non_resident' => $data['wht_rate_non_resident'] ?? $statutoryRuleVersion->wht_rate_non_resident,
            'standard_monthly_hours' => $data['standard_monthly_hours'] ?? $statutoryRuleVersion->standard_monthly_hours,
            'shop_standard_monthly_hours' => $data['shop_standard_monthly_hours'] ?? $statutoryRuleVersion->shop_standard_monthly_hours,
            'night_shift_multiplier' => $data['night_shift_multiplier'] ?? $statutoryRuleVersion->night_shift_multiplier,
            'filing_due_days' => isset($data['filing_due_days'])
                ? array_map('intval', array_filter(array_intersect_key($data['filing_due_days'], config('zambia.filing_due_days')), fn ($d) => $d !== null && $d !== ''))
                : $statutoryRuleVersion->filing_due_days,
            'paye_bands' => $payeBands,
            'minimum_wages' => $minimumWages,
        ]);

        ActivityLog::record('rules', "Updated statutory rules “{$statutoryRuleVersion->name}”", route('platform.statutory-rules.index', ['rule' => $statutoryRuleVersion->id]));

        return back()->with('success', 'Statutory rules updated for all employers.');
    }
}
