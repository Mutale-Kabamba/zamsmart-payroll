<?php

namespace App\Services\Payroll;

use App\Models\CompanyProfile;
use App\Models\EmployeeContract;
use App\Models\StatutoryRuleVersion;

class PayrollCalculatorService
{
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
        $workingDays = max(1, (int) ($inputs['working_days_in_month'] ?? 22));
        $unpaidLeaveDays = max(0.0, (float) ($inputs['unpaid_leave_days'] ?? 0));
        $proRataFactor = isset($inputs['pro_rata_factor'])
            ? max(0.0, min(1.0, (float) $inputs['pro_rata_factor']))
            : max(0.0, ($workingDays - $unpaidLeaveDays) / $workingDays);

        $contractBasic = (float) $contract->basic_salary;
        $effectiveBasic = round($contractBasic * $proRataFactor, 2);

        $standardHours = max(1.0, (float) $rules->standard_monthly_hours);
        $hourlyRate = $contractBasic / $standardHours;

        $otNormalHours = max(0.0, (float) ($inputs['overtime_normal_hours'] ?? 0));
        $otHolidayHours = max(0.0, (float) ($inputs['overtime_holiday_hours'] ?? 0));
        $overtimePay = round(
            ($otNormalHours * $hourlyRate * (float) $rules->overtime_normal_multiplier)
            + ($otHolidayHours * $hourlyRate * (float) $rules->overtime_holiday_multiplier),
            2
        );

        $housing = round((float) ($inputs['housing_allowance'] ?? $contract->housing_allowance) * $proRataFactor, 2);
        $transport = round((float) ($inputs['transport_allowance'] ?? $contract->transport_allowance) * $proRataFactor, 2);
        $otherTaxable = round((float) ($inputs['other_taxable_allowances'] ?? $contract->other_taxable_allowances) * $proRataFactor, 2);
        $nonTaxable = round((float) ($inputs['non_taxable_allowances'] ?? $contract->non_taxable_allowances), 2);
        $bonus = round(max(0.0, (float) ($inputs['bonus'] ?? 0)), 2);

        $taxablePay = round($effectiveBasic + $overtimePay + $housing + $transport + $otherTaxable + $bonus, 2);
        $grossPay = round($taxablePay + $nonTaxable, 2);

        // 1. ZRA Progressive PAYE on taxable emoluments
        $paye = $this->calculatePaye($taxablePay, $rules->paye_bands ?? []);

        // 2. NAPSA (5% employee + 5% employer, capped at statutory ceiling)
        $napsaBaseAmount = $rules->napsa_base === 'basic' ? $effectiveBasic : $grossPay;
        $insurableEarnings = min($napsaBaseAmount, (float) $rules->napsa_insurable_ceiling);
        $napsaEmployee = round(
            min($insurableEarnings * (float) $rules->napsa_employee_rate, (float) $rules->napsa_max_employee_contribution),
            2
        );
        $napsaEmployer = round(
            min($insurableEarnings * (float) $rules->napsa_employer_rate, (float) $rules->napsa_max_employee_contribution),
            2
        );

        // 3. NHIMA (1% employee + 1% employer on basic salary, no ceiling)
        $nhimaBaseAmount = $rules->nhima_base === 'gross' ? $grossPay : $effectiveBasic;
        $nhimaEmployee = round($nhimaBaseAmount * (float) $rules->nhima_employee_rate, 2);
        $nhimaEmployer = round($nhimaBaseAmount * (float) $rules->nhima_employer_rate, 2);

        // 4. Employer-only statutory levies (SDL & Workers' Compensation)
        $sdlEmployer = $company->sdl_applicable ? round($grossPay * (float) $rules->sdl_rate, 2) : 0.0;
        $wcfcbEmployer = round($grossPay * (float) $company->wcfcb_rate, 2);

        // 5. Gratuity accrual (fixed-term contracts under Employment Code Act)
        $gratuityAccrual = ($contract->contract_type === 'fixed_term' && (float) $contract->gratuity_rate > 0)
            ? round($effectiveBasic * (float) $contract->gratuity_rate, 2)
            : 0.0;

        // 6. Voluntary / non-statutory deductions (Section 68 compliant)
        $voluntaryDeductions = $inputs['voluntary_deductions'] ?? ($contract->recurring_deductions ?? []);
        $voluntaryTotal = round(
            collect($voluntaryDeductions)->sum(fn ($d) => max(0.0, (float) ($d['amount'] ?? 0))),
            2
        );

        $totalDeductions = round($paye + $napsaEmployee + $nhimaEmployee + $voluntaryTotal, 2);
        $netPay = round($grossPay - $totalDeductions, 2);

        return [
            'basic_salary' => $effectiveBasic,
            'pro_rata_factor' => round($proRataFactor, 4),
            'working_days_in_month' => $workingDays,
            'unpaid_leave_days' => $unpaidLeaveDays,
            'overtime_normal_hours' => $otNormalHours,
            'overtime_holiday_hours' => $otHolidayHours,
            'overtime_pay' => $overtimePay,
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
            'voluntary_deductions' => array_values($voluntaryDeductions),
            'voluntary_deductions_total' => $voluntaryTotal,
            'total_deductions' => $totalDeductions,
            'net_pay' => $netPay,
        ];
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
