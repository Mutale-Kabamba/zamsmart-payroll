<?php

namespace App\Support;

use App\Models\CbaWageScale;
use App\Models\Employee;
use App\Models\EmployeeContract;
use App\Models\StatutoryRuleVersion;
use Illuminate\Support\Collection;

/**
 * Zambia Employment Code Act No. 3 of 2019 statutory minimum wage schedules,
 * sector standard-hours divisors, and non-blocking statutory allowance suggestions.
 */
class StatutoryWageSchedule
{
    public const SECTORS = [
        'general' => 'General Order (SI 48 of 2023)',
        'shop' => 'Shop Workers (SI 50 of 2023)',
        'domestic' => 'Domestic Workers',
        'transport' => 'Transport (SI 3 of 2025)',
        'exempt' => 'Exempt (Degree / Diploma / Management)',
    ];

    public const PAY_BASES = [
        'monthly' => 'Monthly Salaried',
        'hourly' => 'Hourly / Part-Time',
        'piece_rate' => 'Piece-Rate',
    ];

    /**
     * Default statutory schedules keyed by sector => grade_code.
     *
     * @return array<string, array<string, array{label: string, monthly: float, hourly: ?float, note?: string}>>
     */
    public static function defaults(): array
    {
        return [
            'general' => [
                'grade_1_2' => [
                    'label' => 'Grade 1 & 2 (incl. Security Guards Cat II)',
                    'monthly' => 1487.00,
                    'hourly' => 7.15,
                    'note' => 'Security guards receive +15% night shift differential (18:00–06:00).',
                ],
                'grade_3' => [
                    'label' => 'Grade 3',
                    'monthly' => 1801.98,
                    'hourly' => 8.66,
                ],
                'grade_4' => [
                    'label' => 'Grade 4 (Craft / TEVETA Certificate)',
                    'monthly' => 2119.23,
                    'hourly' => 10.19,
                    'note' => 'Recognised trade or craft certificate holders employed in that trade.',
                ],
                'grade_5' => [
                    'label' => 'Grade 5',
                    'monthly' => 2296.89,
                    'hourly' => 11.04,
                ],
                'grade_6' => [
                    'label' => 'Grade 6',
                    'monthly' => 2680.92,
                    'hourly' => 12.89,
                ],
                'grade_7' => [
                    'label' => 'Grade 7 (Qualified Clerks)',
                    'monthly' => 2861.36,
                    'hourly' => 13.76,
                    'note' => 'Qualified clerks holding formal clerical/accounting credentials.',
                ],
            ],
            'shop' => [
                'grade_1' => [
                    'label' => 'Grade 1',
                    'monthly' => 1487.00,
                    'hourly' => 7.63,
                ],
                'grade_2' => [
                    'label' => 'Grade 2',
                    'monthly' => 1801.98,
                    'hourly' => 9.24,
                ],
                'grade_3' => [
                    'label' => 'Grade 3',
                    'monthly' => 2119.23,
                    'hourly' => 10.87,
                ],
                'grade_4' => [
                    'label' => 'Grade 4',
                    'monthly' => 2296.89,
                    'hourly' => 11.78,
                ],
                'grade_5' => [
                    'label' => 'Grade 5',
                    'monthly' => 2680.92,
                    'hourly' => 13.75,
                ],
                'grade_6' => [
                    'label' => 'Grade 6',
                    'monthly' => 2993.81,
                    'hourly' => 15.35,
                ],
                'grade_7' => [
                    'label' => 'Grade 7 (Qualified Bookkeepers)',
                    'monthly' => 3275.58,
                    'hourly' => 16.80,
                    'note' => 'Qualified bookkeepers under Shop Workers Order.',
                ],
            ],
            'domestic' => [
                'unclassified' => [
                    'label' => 'Unclassified Domestic Worker',
                    'monthly' => 1100.00,
                    'hourly' => null,
                ],
            ],
            'transport' => [
                'bus_driver' => [
                    'label' => 'Bus Driver',
                    'monthly' => 3000.00,
                    'hourly' => null,
                ],
                'truck_driver' => [
                    'label' => 'Truck Driver',
                    'monthly' => 4000.00,
                    'hourly' => null,
                ],
            ],
        ];
    }

    /**
     * Standard monthly hours divisor for an employee sector:
     * 195 hrs/mo (45 hrs/wk) for Shop Workers, 208 hrs/mo (48 hrs/wk) for all other sectors.
     */
    public static function standardMonthlyHours(?string $sector, ?StatutoryRuleVersion $rules = null): float
    {
        if (strtolower((string) $sector) === 'shop') {
            return max(1.0, (float) ($rules?->shop_standard_monthly_hours ?: 195.00));
        }

        return max(1.0, (float) ($rules?->standard_monthly_hours ?: 208.00));
    }

    /**
     * Resolve the applicable minimum wage floor for an employee.
     * Priority: Exempt → active JIC/CBA scale → structured SI schedule → legacy flat minimum_wages.
     *
     * @param  Collection<int, CbaWageScale>|null  $cbaScales
     * @return array{source: string, label: string, monthly: ?float, hourly: ?float, monthly_hours: float}
     */
    public static function resolveFloor(
        Employee $employee,
        ?StatutoryRuleVersion $rules = null,
        ?Collection $cbaScales = null
    ): array {
        $sector = strtolower((string) ($employee->wage_sector ?: $employee->job_category ?: ''));
        $grade = strtolower((string) ($employee->wage_grade ?: ''));
        $monthlyHours = self::standardMonthlyHours($sector, $rules);

        if ($employee->is_wage_exempt || $sector === 'exempt' || $employee->job_category === 'management') {
            return [
                'source' => 'exempt',
                'label' => 'Exempt (Contract / Management)',
                'monthly' => null,
                'hourly' => null,
                'monthly_hours' => $monthlyHours,
            ];
        }

        // 1. Registered CBA / JIC override takes precedence over default statutory orders.
        if ($cbaScales && $cbaScales->isNotEmpty() && $grade !== '') {
            $match = $cbaScales->first(fn (CbaWageScale $s) => strtolower($s->grade_code) === $grade);
            if ($match) {
                $hourly = $match->hourly_minimum !== null
                    ? (float) $match->hourly_minimum
                    : round(((float) $match->monthly_minimum) / $monthlyHours, 2);

                return [
                    'source' => 'cba',
                    'label' => "CBA: {$match->cba_name} — {$match->grade_label}",
                    'monthly' => (float) $match->monthly_minimum,
                    'hourly' => $hourly,
                    'monthly_hours' => $monthlyHours,
                ];
            }
        }

        // 2. Structured statutory order schedule (SI 48/2023, SI 50/2023, Domestic, SI 3/2025).
        $schedules = ($rules && ! empty($rules->minimum_wage_schedules))
            ? $rules->minimum_wage_schedules
            : self::defaults();

        if ($sector !== '' && isset($schedules[$sector])) {
            $gradeKey = $grade !== '' && isset($schedules[$sector][$grade])
                ? $grade
                : array_key_first($schedules[$sector]);

            if ($gradeKey !== null && isset($schedules[$sector][$gradeKey])) {
                $row = $schedules[$sector][$gradeKey];
                $monthly = isset($row['monthly']) ? (float) $row['monthly'] : null;
                $hourly = isset($row['hourly']) && $row['hourly'] !== null
                    ? (float) $row['hourly']
                    : ($monthly !== null ? round($monthly / $monthlyHours, 2) : null);

                return [
                    'source' => 'statutory',
                    'label' => (self::SECTORS[$sector] ?? ucfirst($sector)).' — '.($row['label'] ?? $gradeKey),
                    'monthly' => $monthly,
                    'hourly' => $hourly,
                    'monthly_hours' => $monthlyHours,
                ];
            }
        }

        // 3. Fallback to legacy flat minimum_wages map.
        $legacy = $rules?->minimum_wages ?? [];
        $legacyAmount = isset($legacy[$employee->job_category]) ? (float) $legacy[$employee->job_category] : null;
        if ($legacyAmount !== null && $legacyAmount > 0) {
            return [
                'source' => 'legacy',
                'label' => ucfirst((string) $employee->job_category).' (Configured Default)',
                'monthly' => $legacyAmount,
                'hourly' => round($legacyAmount / $monthlyHours, 2),
                'monthly_hours' => $monthlyHours,
            ];
        }

        return [
            'source' => 'none',
            'label' => 'No minimum floor configured',
            'monthly' => null,
            'hourly' => null,
            'monthly_hours' => $monthlyHours,
        ];
    }

    /**
     * Non-blocking suggestions for standard Zambian statutory allowances that are conditional
     * ("where housing/transport/meals are not provided").
     *
     * @param  array<int, string>  $presentCodes
     * @return array<int, array{code: string, name: string, amount_label: string, reason: string}>
     */
    public static function suggestedAllowances(
        Employee $employee,
        ?EmployeeContract $contract,
        array $presentCodes = []
    ): array {
        $sector = strtolower((string) ($employee->wage_sector ?: $employee->job_category ?: ''));
        if ($employee->is_wage_exempt || $sector === 'exempt' || $employee->job_category === 'management') {
            return [];
        }

        $codes = array_map('strtoupper', $presentCodes);
        if ($contract) {
            if ((float) $contract->housing_allowance > 0) {
                $codes[] = 'HOUSING';
            }
            if ((float) $contract->transport_allowance > 0) {
                $codes[] = 'TRANSPORT';
            }
            foreach (($contract->recurring_earnings ?? []) as $e) {
                if (! empty($e['code'])) {
                    $codes[] = strtoupper((string) $e['code']);
                }
            }
        }
        $codes = array_unique($codes);
        $basic = (float) ($contract?->basic_salary ?? 0);
        $suggestions = [];

        if (in_array($sector, ['general', 'shop'], true)) {
            if (! in_array('HOUSING', $codes, true)) {
                $est = $basic > 0 ? ' (≈ K'.number_format($basic * 0.30, 2).')' : '';
                $suggestions[] = [
                    'code' => 'HOUSING',
                    'name' => 'Housing Allowance',
                    'amount_label' => '30% of Basic'.$est,
                    'reason' => 'Required under General & Shop orders where housing is not provided.',
                ];
            }
            if (! in_array('TRANSPORT', $codes, true)) {
                $suggestions[] = [
                    'code' => 'TRANSPORT',
                    'name' => 'Transport Allowance',
                    'amount_label' => 'K200.00 / mo',
                    'reason' => 'Applies if employee lives > 3 km away and transport is not provided.',
                ];
            }
            if (! in_array('MEAL', $codes, true) && ! in_array('LUNCH', $codes, true)) {
                $suggestions[] = [
                    'code' => 'MEAL',
                    'name' => 'Lunch Allowance',
                    'amount_label' => 'K180.00 / mo',
                    'reason' => 'Required under General & Shop orders where meals are not provided.',
                ];
            }
        } elseif ($sector === 'domestic') {
            if (! in_array('TRANSPORT', $codes, true)) {
                $suggestions[] = [
                    'code' => 'TRANSPORT',
                    'name' => 'Transport Allowance',
                    'amount_label' => 'K200.00 / mo',
                    'reason' => 'Applies to domestic workers without employer-provided transport.',
                ];
            }
        }

        if ($employee->uses_own_tools && ! in_array('TOOL_ALLOWANCE', $codes, true)) {
            $suggestions[] = [
                'code' => 'TOOL_ALLOWANCE',
                'name' => 'Tool Allowance',
                'amount_label' => 'K150.00 / mo',
                'reason' => 'Employee is flagged as using their own tools.',
            ];
        }

        if ($employee->uses_own_machine && ! in_array('MACHINE_ALLOWANCE', $codes, true)) {
            $suggestions[] = [
                'code' => 'MACHINE_ALLOWANCE',
                'name' => 'Machine Allowance',
                'amount_label' => 'K150.00 / mo',
                'reason' => 'Tailors/repairers using their own sewing machine receive K150/mo.',
            ];
        }

        return $suggestions;
    }
}
