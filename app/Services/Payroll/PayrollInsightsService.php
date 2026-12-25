<?php

namespace App\Services\Payroll;

use App\Models\PayrollRun;

/**
 * Rule-based summary of what changed in a run against the last locked regular run:
 * totals, headcount movements, overtime and open alerts. No external AI.
 */
class PayrollInsightsService
{
    /** @return array{previous: ?PayrollRun, net: array, gross: array, headcount: int, joiners: array, leavers: array, overtime: array, blockers: int, warnings: int, first_blocker_item: ?int, notes: array<int, string>} */
    public function forRun(PayrollRun $run): array
    {
        $run->loadMissing('items.employee', 'anomalyFlags');
        $items = $run->items;
        $isOffCycle = $run->isOffCycle();

        $previous = $isOffCycle ? null : PayrollRun::query()
            ->where('sequence', 0)
            ->where('period', '<', $run->period)
            ->whereIn('status', ['approved', 'paid'])
            ->orderByDesc('period')
            ->with('items.employee')
            ->first();

        $prevItems = $previous?->items ?? collect();
        $nowIds = $items->pluck('employee_id');
        $prevIds = $prevItems->pluck('employee_id');

        $open = $run->anomalyFlags->whereNull('resolved_at');
        $firstBlocker = $open->firstWhere('severity', 'blocker');

        $result = [
            'previous' => $previous,
            'net' => $this->delta((float) $items->sum('net_pay'), $previous ? (float) $prevItems->sum('net_pay') : null),
            'gross' => $this->delta((float) $items->sum('gross_pay'), $previous ? (float) $prevItems->sum('gross_pay') : null),
            'headcount' => $items->count(),
            'joiners' => $previous ? $items->whereNotIn('employee_id', $prevIds)->map(fn ($i) => $i->employee->full_name)->values()->all() : [],
            'leavers' => $previous ? $prevItems->whereNotIn('employee_id', $nowIds)->map(fn ($i) => $i->employee->full_name)->values()->all() : [],
            'overtime' => $this->delta((float) $items->sum('overtime_pay'), $previous ? (float) $prevItems->sum('overtime_pay') : null),
            'blockers' => $open->where('severity', 'blocker')->count(),
            'warnings' => $open->where('severity', '!=', 'blocker')->count(),
            'first_blocker_item' => $firstBlocker ? ($firstBlocker->payroll_item_id ?? $items->firstWhere('employee_id', $firstBlocker->employee_id)?->id) : null,
            'notes' => [],
        ];

        $result['notes'] = $this->notes($result, $items, $prevItems);

        return $result;
    }

    /** @return array{now: float, before: ?float, change: ?float, pct: ?float} */
    private function delta(float $now, ?float $before): array
    {
        return [
            'now' => round($now, 2),
            'before' => $before === null ? null : round($before, 2),
            'change' => $before === null ? null : round($now - $before, 2),
            'pct' => ($before === null || abs($before) < 0.01) ? null : round(($now - $before) / $before * 100, 1),
        ];
    }

    /** Plain-language observations, most important first. */
    private function notes(array $r, $items, $prevItems): array
    {
        $notes = [];
        if ($r['blockers']) {
            $notes[] = "{$r['blockers']} ".($r['blockers'] === 1 ? 'alert blocks' : 'alerts block').' approval.';
        }
        if ($r['previous'] === null) {
            return $notes;
        }
        if ($r['net']['pct'] !== null && abs($r['net']['pct']) >= 10) {
            $notes[] = 'Net pay is '.($r['net']['change'] > 0 ? 'up' : 'down')." {$this->pct($r['net']['pct'])} on {$r['previous']->period}.";
        }
        if ($r['joiners']) {
            $notes[] = count($r['joiners']).' new on payroll: '.$this->names($r['joiners']).'.';
        }
        if ($r['leavers']) {
            $notes[] = count($r['leavers']).' no longer paid: '.$this->names($r['leavers']).'.';
        }
        if ($r['overtime']['change'] !== null && $r['overtime']['change'] >= 1000 && ($r['overtime']['pct'] === null || $r['overtime']['pct'] >= 25)) {
            $notes[] = 'Overtime is up K'.number_format($r['overtime']['change'], 2).'.';
        }

        // Biggest individual swing in net pay among people paid both months.
        $prevNet = $prevItems->pluck('net_pay', 'employee_id');
        $swing = $items->filter(fn ($i) => $prevNet->has($i->employee_id) && $prevNet[$i->employee_id] > 0)
            ->map(fn ($i) => ['name' => $i->employee->full_name, 'pct' => ($i->net_pay - $prevNet[$i->employee_id]) / $prevNet[$i->employee_id] * 100])
            ->sortByDesc(fn ($s) => abs($s['pct']))->first();
        if ($swing && abs($swing['pct']) >= 20) {
            $notes[] = "{$swing['name']}'s net pay ".($swing['pct'] > 0 ? 'rose' : 'fell').' '.$this->pct(round($swing['pct'], 1)).'.';
        }

        return $notes;
    }

    private function pct(float $pct): string
    {
        return rtrim(rtrim(number_format(abs($pct), 1), '0'), '.').'%';
    }

    private function names(array $names): string
    {
        return count($names) > 3 ? implode(', ', array_slice($names, 0, 3)).' and '.(count($names) - 3).' more' : implode(', ', $names);
    }
}
