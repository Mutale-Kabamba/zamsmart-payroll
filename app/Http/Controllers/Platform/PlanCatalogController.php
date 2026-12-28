<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Support\PlanCatalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Super Admin editor for pricing cards (ZMW) and the public Feature Matrix.
 * Changes persist in the database via Cms and immediately sync across /pricing,
 * PlanGateService billing, CompanySubscription, and Growth Hub MRR.
 */
class PlanCatalogController extends Controller
{
    public function index(): View
    {
        $plans = PlanCatalog::plans();
        $matrix = PlanCatalog::matrix();

        return view('platform.plans.index', compact('plans', 'matrix'));
    }

    public function updatePlans(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'plans' => ['required', 'array'],
            'plans.*.name' => ['required', 'string', 'max:60'],
            'plans.*.tagline' => ['nullable', 'string', 'max:140'],
            'plans.*.monthly_price' => ['nullable', 'numeric', 'min:0'],
            'plans.*.annual_price' => ['nullable', 'numeric', 'min:0'],
            'plans.*.included_staff' => ['nullable', 'integer', 'min:0'],
            'plans.*.extra_staff_rate' => ['nullable', 'numeric', 'min:0'],
            'plans.*.support' => ['nullable', 'string', 'max:80'],
            'plans.*.popular' => ['nullable', 'boolean'],
        ]);

        $overrides = [];
        foreach (config('plans.plans', []) as $slug => $defaults) {
            if (! isset($data['plans'][$slug])) {
                continue;
            }
            $row = $data['plans'][$slug];
            $monthly = $row['monthly_price'] !== null && $row['monthly_price'] !== '' ? (float) $row['monthly_price'] : $defaults['monthly_price'];
            $annual = $row['annual_price'] !== null && $row['annual_price'] !== '' ? (float) $row['annual_price'] : ($monthly !== null ? round($monthly * 10, 2) : $defaults['annual_price']);

            $overrides[$slug] = [
                'name' => trim((string) $row['name']),
                'tagline' => trim((string) ($row['tagline'] ?? $defaults['tagline'])),
                'popular' => (bool) ($row['popular'] ?? false),
                'monthly_price' => $monthly,
                'annual_price' => $annual,
                'annual_savings' => ($monthly !== null && $annual !== null) ? max(0, round(($monthly * 12) - $annual, 2)) : ($defaults['annual_savings'] ?? null),
                'included_staff' => $row['included_staff'] !== null && $row['included_staff'] !== '' ? (int) $row['included_staff'] : $defaults['included_staff'],
                'extra_staff_rate' => $row['extra_staff_rate'] !== null && $row['extra_staff_rate'] !== '' ? (float) $row['extra_staff_rate'] : $defaults['extra_staff_rate'],
                'support' => trim((string) ($row['support'] ?? $defaults['support'])),
            ];
        }

        PlanCatalog::savePlans($overrides);
        ActivityLog::record('billing', 'Updated platform pricing plans', route('platform.plans.index'));

        return back()->with('success', 'Plans & pricing updated — synced immediately to /pricing and billing.');
    }

    public function updateMatrix(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'matrix' => ['required', 'array'],
        ]);

        $clean = [];
        foreach ($data['matrix'] as $group => $rows) {
            $groupName = trim((string) $group);
            if ($groupName === '' || ! is_array($rows)) {
                continue;
            }
            $clean[$groupName] = [];
            foreach ($rows as $row) {
                $label = trim((string) ($row['label'] ?? ''));
                if ($label === '') {
                    continue;
                }
                $tiers = array_map(fn ($v) => trim((string) $v) ?: '—', array_slice(array_values($row['tiers'] ?? []), 0, 4));
                while (count($tiers) < 4) {
                    $tiers[] = '—';
                }
                $clean[$groupName][] = [
                    'label' => $label,
                    'status' => trim((string) ($row['status'] ?? 'Live')) ?: 'Live',
                    'tiers' => $tiers,
                ];
            }
        }

        PlanCatalog::saveMatrix($clean);
        ActivityLog::record('billing', 'Updated public Feature Matrix', route('platform.plans.index'));

        return back()->with('success', 'Feature Matrix updated — synced immediately to /pricing.');
    }

    public function reset(): RedirectResponse
    {
        PlanCatalog::reset();
        ActivityLog::record('billing', 'Reset plans & Feature Matrix to defaults', route('platform.plans.index'));

        return back()->with('success', 'Plans and Feature Matrix reset to default configuration.');
    }
}
