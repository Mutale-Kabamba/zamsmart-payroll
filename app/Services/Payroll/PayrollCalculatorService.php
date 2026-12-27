<?php

namespace App\Services\Payroll;

use App\Models\CompanyProfile;
use App\Models\EmployeeContract;
use App\Models\PayComponent;
use App\Models\StatutoryRuleVersion;

class PayrollCalculatorService
{
    /**
     * Build the starting itemized earning & deduction lines from an employee's active contract.
     *
     * @return array<int, array<string, mixed>>
     */
    public function buildDefaultLines(EmployeeContract $contract): array
    {
        $componentsByCode = PayComponent::query()->get()->keyBy('code');
        $lines = [];

        if ((float) $contract->housing_allowance > 0) {
            $comp = $componentsByCode->get('HOUSING');
            $lines[] = [
                'pay_component_id' => $comp?->id,
                'category' => 'earning',
                'code' => 'HOUSING',
                'name' => $comp?->name ?? 'Housing Allowance',
                'calculation_type' => 'fixed',
                'rate' => (float) $contract->housing_allowance,
                'quantity' => 1,
                'is_taxable' => true,
                'is_pro_rata' => true,
                'consent_signed' => true,
                'source' => 'contract',
                'save_to_contract' => false,
                'notes' => null,
            ];
        }

        if ((float) $contract->transport_allowance > 0) {
            $comp = $componentsByCode->get('TRANSPORT');
            $lines[] = [
                'pay_component_id' => $comp?->id,
                'category' => 'earning',
                'code' => 'TRANSPORT',
                'name' => $comp?->name ?? 'Transport Allowance',
                'calculation_type' => 'fixed',
                'rate' => (float) $contract->transport_allowance,
                'quantity' => 1,
                'is_taxable' => true,
                'is_pro_rata' => true,
                'consent_signed' => true,
                'source' => 'contract',
                'save_to_contract' => false,
                'notes' => null,
            ];
        }

        $recurringEarnings = $contract->recurring_earnings ?? [];
        if (! empty($recurringEarnings)) {
            foreach ($recurringEarnings as $earning) {
                $code = $earning['code'] ?? null;
                $comp = $code ? $componentsByCode->get($code) : null;
                $lines[] = [
                    'pay_component_id' => $earning['pay_component_id'] ?? $comp?->id,
                    'category' => 'earning',
                    'code' => $code,
                    'name' => $earning['name'] ?? ($comp?->name ?? 'Allowance'),
                    'calculation_type' => $earning['calculation_type'] ?? 'fixed',
                    'rate' => (float) ($earning['rate'] ?? $earning['amount'] ?? 0),
                    'quantity' => (float) ($earning['quantity'] ?? 1),
                    'is_taxable' => (bool) ($earning['is_taxable'] ?? true),
                    'is_pro_rata' => (bool) ($earning['is_pro_rata'] ?? false),
                    'consent_signed' => true,
                    'source' => 'contract',
                    'save_to_contract' => false,
                    'notes' => $earning['notes'] ?? null,
                ];
            }
        } else {
            if ((float) $contract->other_taxable_allowances > 0) {
                $lines[] = [
                    'pay_component_id' => null,
                    'category' => 'earning',
                    'code' => 'OTHER_TAXABLE',
                    'name' => 'Other Taxable Allowances',
                    'calculation_type' => 'fixed',
                    'rate' => (float) $contract->other_taxable_allowances,
                    'quantity' => 1,
                    'is_taxable' => true,
                    'is_pro_rata' => true,
                    'consent_signed' => true,
                    'source' => 'contract',
                    'save_to_contract' => false,
                    'notes' => null,
                ];
            }

            if ((float) $contract->non_taxable_allowances > 0) {
                $lines[] = [
                    'pay_component_id' => null,
                    'category' => 'earning',
                    'code' => 'NON_TAXABLE',
                    'name' => 'Non-Taxable Allowances',
                    'calculation_type' => 'fixed',
                    'rate' => (float) $contract->non_taxable_allowances,
                    'quantity' => 1,
                    'is_taxable' => false,
                    'is_pro_rata' => false,
                    'consent_signed' => true,
                    'source' => 'contract',
                    'save_to_contract' => false,
                    'notes' => null,
                ];
            }
        }

        foreach (($contract->recurring_deductions ?? []) as $ded) {
            $code = $ded['code'] ?? null;
            $comp = $code ? $componentsByCode->get($code) : null;
            $lines[] = [
                'pay_component_id' => $ded['pay_component_id'] ?? $comp?->id,
                'category' => 'deduction',
                'code' => $code,
                'name' => $ded['name'] ?? ($comp?->name ?? 'Voluntary Deduction'),
                'calculation_type' => $ded['calculation_type'] ?? 'fixed',
                'rate' => (float) ($ded['rate'] ?? $ded['amount'] ?? 0),
                'quantity' => (float) ($ded['quantity'] ?? 1),
                'is_taxable' => false,
                'is_pro_rata' => false,
                'consent_signed' => (bool) ($ded['consent_signed'] ?? true),
                'source' => 'contract',
                'save_to_contract' => false,
                'notes' => $ded['notes'] ?? null,
            ];
        }

        return $lines;
    }

    /**
     * Deterministic Zambian payroll calculation for a single employee.
     *
     * @param  array<string, mixed>  $inputs
     * @return array<string, mixed>
     */
    public function calculate(
        EmployeeContract $contract,
        StatutoryRuleVersion $rules,
        CompanyProfile $company,
        array $inputs = []
    ): array {
        $workingDays = max(1.0, (float) ($inputs['working_days_in_month'] ?? 22));
        $unpaidLeaveDays = max(0.0, (float) ($inputs['unpaid_leave_days'] ?? 0));
        $proRataFactor = isset($inputs['pro_rata_factor'])
            ? max(0.0, min(1.0, (float) $inputs['pro_rata_factor']))
            : max(0.0, ($workingDays - $unpaidLeaveDays) / $workingDays);

        $contractBasic = (float) $contract->basic_salary;
        // Off-cycle runs (bonus, arrears, final dues) pay only their own lines, never the monthly basic.
        $excludeBasic = (bool) ($inputs['exclude_basic'] ?? false);
        $effectiveBasic = $excludeBasic ? 0.0 : round($contractBasic * $proRataFactor, 2);

        // Amounts already taxed in this month's earlier locked runs (off-cycle runs only).
        $prior = [
            'taxable_pay' => max(0.0, (float) ($inputs['prior']['taxable_pay'] ?? 0)),
            'paye' => max(0.0, (float) ($inputs['prior']['paye'] ?? 0)),
            'napsa_employee' => max(0.0, (float) ($inputs['prior']['napsa_employee'] ?? 0)),
            'napsa_employer' => max(0.0, (float) ($inputs['prior']['napsa_employer'] ?? 0)),
            'napsa_insurable' => max(0.0, (float) ($inputs['prior']['napsa_insurable'] ?? 0)),
        ];

        $sector = $inputs['wage_sector'] ?? $contract->employee?->wage_sector ?? $contract->employee?->job_category;
        $standardHours = \App\Support\StatutoryWageSchedule::standardMonthlyHours($sector, $rules);
        $hourlyRate = $contractBasic / $standardHours;

        $otNormalHours = max(0.0, (float) ($inputs['overtime_normal_hours'] ?? 0));
        $otHolidayHours = max(0.0, (float) ($inputs['overtime_holiday_hours'] ?? 0));
        $overtimePay = round(
            ($otNormalHours * $hourlyRate * (float) $rules->overtime_normal_multiplier)
            + ($otHolidayHours * $hourlyRate * (float) $rules->overtime_holiday_multiplier),
            2
        );

        // Statutory +15% night shift differential for hours between 18:00 and 06:00 (sits alongside manual NIGHT allowance).
        $nightShiftHours = max(0.0, (float) ($inputs['night_shift_hours'] ?? 0));
        $nightShiftMultiplier = max(0.0, (float) ($rules->night_shift_multiplier ?? 0.15));
        $nightShiftPay = round($nightShiftHours * $hourlyRate * $nightShiftMultiplier, 2);

        $hasLines = array_key_exists('lines', $inputs) && is_array($inputs['lines']);
        $computedLines = [];

        if ($hasLines) {
            $housing = 0.0;
            $transport = 0.0;
            $otherTaxable = 0.0;
            $nonTaxable = 0.0;
            $bonus = 0.0;

            $rawDeductionLines = [];
            $deferredGrossLines = [];

            foreach ($inputs['lines'] as $line) {
                $category = ($line['category'] ?? 'earning') === 'deduction' ? 'deduction' : 'earning';
                $name = trim((string) ($line['name'] ?? ''));
                if ($name === '') {
                    continue;
                }

                $calcType = in_array($line['calculation_type'] ?? 'fixed', ['fixed', 'percentage_basic', 'percentage_gross', 'rate_x_qty'], true)
                    ? $line['calculation_type']
                    : 'fixed';
                $rate = max(0.0, (float) ($line['rate'] ?? 0));
                $quantity = max(0.0, (float) ($line['quantity'] ?? 1));
                $isTaxable = $category === 'earning' ? (bool) ($line['is_taxable'] ?? true) : false;
                $isProRata = $category === 'earning' ? (bool) ($line['is_pro_rata'] ?? false) : false;
                $code = ! empty($line['code']) ? strtoupper(trim((string) $line['code'])) : null;

                $normalized = [
                    'pay_component_id' => ! empty($line['pay_component_id']) ? (int) $line['pay_component_id'] : null,
                    'category' => $category,
                    'code' => $code,
                    'name' => $name,
                    'calculation_type' => $calcType,
                    'rate' => $rate,
                    'quantity' => $calcType === 'rate_x_qty' ? $quantity : 1.0,
                    'amount' => 0.0,
                    'is_taxable' => $isTaxable,
                    'is_pro_rata' => $isProRata,
                    'consent_signed' => $category === 'deduction' ? (bool) ($line['consent_signed'] ?? true) : true,
                    'source' => in_array($line['source'] ?? null, ['contract', 'one_off'], true) ? $line['source'] : 'one_off',
                    'save_to_contract' => (bool) ($line['save_to_contract'] ?? false),
                    'notes' => isset($line['notes']) && trim((string) $line['notes']) !== '' ? trim((string) $line['notes']) : null,
                ];

                if ($category === 'deduction') {
                    $rawDeductionLines[] = $normalized;

                    continue;
                }

                // Pass 2 lines: a percentage of gross can only be worked out once the other earnings are known.
                if ($calcType === 'percentage_gross') {
                    $computedLines[] = $normalized;
                    $deferredGrossLines[] = array_key_last($computedLines);

                    continue;
                }

                $rawAmount = match ($calcType) {
                    'percentage_basic' => $contractBasic * ($rate / 100.0),
                    'rate_x_qty' => $rate * $normalized['quantity'],
                    default => $rate,
                };

                $amount = round(max(0.0, $isProRata ? $rawAmount * $proRataFactor : $rawAmount), 2);
                $normalized['amount'] = $amount;
                $computedLines[] = $normalized;
            }

            if ($deferredGrossLines !== []) {
                $baseGross = $effectiveBasic + $overtimePay;
                foreach ($computedLines as $index => $computed) {
                    if (! in_array($index, $deferredGrossLines, true)) {
                        $baseGross += $computed['amount'];
                    }
                }
                foreach ($deferredGrossLines as $index) {
                    $line = $computedLines[$index];
                    $rawAmount = $baseGross * ($line['rate'] / 100.0);
                    $computedLines[$index]['amount'] = round(max(0.0, $line['is_pro_rata'] ? $rawAmount * $proRataFactor : $rawAmount), 2);
                }
            }

            foreach ($computedLines as $computed) {
                $amount = $computed['amount'];
                if (! $computed['is_taxable']) {
                    $nonTaxable += $amount;
                } elseif ($computed['code'] === 'HOUSING') {
                    $housing += $amount;
                } elseif ($computed['code'] === 'TRANSPORT') {
                    $transport += $amount;
                } elseif ($computed['code'] === 'BONUS') {
                    $bonus += $amount;
                } else {
                    $otherTaxable += $amount;
                }
            }

            $housing = round($housing, 2);
            $transport = round($transport, 2);
            $otherTaxable = round($otherTaxable, 2);
            $nonTaxable = round($nonTaxable, 2);
            $bonus = round($bonus, 2);
        } else {
            $housing = round((float) ($inputs['housing_allowance'] ?? $contract->housing_allowance) * $proRataFactor, 2);
            $transport = round((float) ($inputs['transport_allowance'] ?? $contract->transport_allowance) * $proRataFactor, 2);
            $otherTaxable = round((float) ($inputs['other_taxable_allowances'] ?? $contract->other_taxable_allowances) * $proRataFactor, 2);
            $nonTaxable = round((float) ($inputs['non_taxable_allowances'] ?? $contract->non_taxable_allowances), 2);
            $bonus = round(max(0.0, (float) ($inputs['bonus'] ?? 0)), 2);
            $rawDeductionLines = [];
        }

        $taxablePay = round($effectiveBasic + $overtimePay + $nightShiftPay + $housing + $transport + $otherTaxable + $bonus, 2);
        $grossPay = round($taxablePay + $nonTaxable, 2);

        // 1. ZRA Progressive PAYE on taxable emoluments. With earlier runs this month, PAYE is the tax on
        //    the month's combined taxable pay less the PAYE those runs already deducted (cumulative).
        $paye = round(max(0.0,
            $this->calculatePaye($taxablePay + $prior['taxable_pay'], $rules->paye_bands ?? []) - $prior['paye']
        ), 2);

        // 2. NAPSA (5% employee + 5% employer, capped at statutory ceiling for the month as a whole)
        // Legally exempt employees (e.g. pre-Feb 2000 PSPF/LASF, Defence Force, formal Exemption Order) pay 0.
        $napsaExempt = (bool) ($inputs['napsa_exempt'] ?? $contract->employee?->napsa_exempt ?? false);
        if ($napsaExempt) {
            $insurableEarnings = 0.0;
            $napsaEmployee = 0.0;
            $napsaEmployer = 0.0;
        } else {
            $napsaBaseAmount = $rules->napsa_base === 'basic' ? $effectiveBasic : $grossPay;
            $insurableEarnings = max(0.0, min($napsaBaseAmount, (float) $rules->napsa_insurable_ceiling - $prior['napsa_insurable']));
            $napsaMax = (float) $rules->napsa_max_employee_contribution;
            $napsaEmployee = round(max(0.0,
                min($insurableEarnings * (float) $rules->napsa_employee_rate, $napsaMax - $prior['napsa_employee'])
            ), 2);
            $napsaEmployer = round(max(0.0,
                min($insurableEarnings * (float) $rules->napsa_employer_rate, $napsaMax - $prior['napsa_employer'])
            ), 2);
        }

        // 3. NHIMA (1% employee + 1% employer on basic salary, no ceiling)
        $nhimaBaseAmount = $rules->nhima_base === 'gross' ? $grossPay : $effectiveBasic;
        $nhimaEmployee = round($nhimaBaseAmount * (float) $rules->nhima_employee_rate, 2);
        $nhimaEmployer = round($nhimaBaseAmount * (float) $rules->nhima_employer_rate, 2);

        // 4. Employer-only statutory levies (SDL & Workers' Compensation)
        $sdlEmployer = $company->sdl_applicable ? round($grossPay * (float) $rules->sdl_rate, 2) : 0.0;
        $wcfcbEmployer = round($grossPay * (float) $company->wcfcb_rate, 2);

        // 5. Gratuity accrual (fixed-term contracts under Employment Code Act)
        $gratuityAccrual = (! $excludeBasic && $contract->contract_type === 'fixed_term' && (float) $contract->gratuity_rate > 0)
            ? round($effectiveBasic * (float) $contract->gratuity_rate, 2)
            : 0.0;

        // 6. Voluntary / non-statutory deductions (Section 68 compliant)
        if ($hasLines) {
            $voluntaryDeductions = [];
            foreach ($rawDeductionLines as $ded) {
                $amount = match ($ded['calculation_type']) {
                    'percentage_basic' => $effectiveBasic * ($ded['rate'] / 100.0),
                    'percentage_gross' => $grossPay * ($ded['rate'] / 100.0),
                    'rate_x_qty' => $ded['rate'] * $ded['quantity'],
                    default => $ded['rate'],
                };
                $ded['amount'] = round(max(0.0, $amount), 2);
                $computedLines[] = $ded;

                $voluntaryDeductions[] = [
                    'pay_component_id' => $ded['pay_component_id'],
                    'code' => $ded['code'],
                    'name' => $ded['name'],
                    'calculation_type' => $ded['calculation_type'],
                    'rate' => $ded['rate'],
                    'quantity' => $ded['quantity'],
                    'amount' => $ded['amount'],
                    'consent_signed' => $ded['consent_signed'],
                ];
            }
        } else {
            $voluntaryDeductions = $inputs['voluntary_deductions'] ?? ($contract->recurring_deductions ?? []);
        }

        $voluntaryTotal = round(
            collect($voluntaryDeductions)->sum(fn ($d) => max(0.0, (float) ($d['amount'] ?? 0))),
            2
        );

        $totalDeductions = round($paye + $napsaEmployee + $nhimaEmployee + $voluntaryTotal, 2);
        $netPay = round($grossPay - $totalDeductions, 2);

        $result = [
            'basic_salary' => $effectiveBasic,
            'pro_rata_factor' => round($proRataFactor, 4),
            'working_days_in_month' => $workingDays,
            'unpaid_leave_days' => $unpaidLeaveDays,
            'overtime_normal_hours' => $otNormalHours,
            'overtime_holiday_hours' => $otHolidayHours,
            'night_shift_hours' => $nightShiftHours,
            'overtime_pay' => $overtimePay,
            'night_shift_pay' => $nightShiftPay,
            'housing_allowance' => $housing,
            'transport_allowance' => $transport,
            'other_taxable_allowances' => $otherTaxable,
            'non_taxable_allowances' => $nonTaxable,
            'bonus' => $bonus,
            'gross_pay' => $grossPay,
            'taxable_pay' => $taxablePay,
            'paye' => $paye,
            'napsa_employee' => $napsaEmployee,
            'napsa_employer' => $napsaEmployer,
            'nhima_employee' => $nhimaEmployee,
            'nhima_employer' => $nhimaEmployer,
            'sdl_employer' => $sdlEmployer,
            'wcfcb_employer' => $wcfcbEmployer,
            'gratuity_accrual' => $gratuityAccrual,
            'napsa_insurable' => round($insurableEarnings, 2),
            'voluntary_deductions' => array_values($voluntaryDeductions),
            'voluntary_deductions_total' => $voluntaryTotal,
            'total_deductions' => $totalDeductions,
            'net_pay' => $netPay,
        ];

        if ($hasLines) {
            $result['computed_lines'] = $computedLines;
        }

        return $result;
    }

    /**
     * Progressive PAYE calculation using versioned tax bands.
     *
     * @param  array<int, array{min: float|int, max: float|int|null, rate: float}>  $bands
     */
    public function calculatePaye(float $taxablePay, array $bands): float
    {
        if ($taxablePay <= 0) {
            return 0.0;
        }

        $tax = 0.0;
        foreach ($bands as $band) {
            $min = (float) ($band['min'] ?? 0);
            $max = isset($band['max']) && $band['max'] !== null ? (float) $band['max'] : null;
            $rate = (float) ($band['rate'] ?? 0);

            if ($taxablePay <= $min) {
                continue;
            }

            $upper = $max === null ? $taxablePay : min($taxablePay, $max);
            $taxableInBand = max(0.0, $upper - $min);
            $tax += $taxableInBand * $rate;
        }

        return round($tax, 2);
    }
}
