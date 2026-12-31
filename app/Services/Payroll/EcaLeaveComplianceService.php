<?php

namespace App\Services\Payroll;

use App\Models\Employee;
use Carbon\Carbon;

/**
 * Employment Code Act No. 3 of 2019 (ECA) compliance calculators:
 * - Sick leave s.38 rolling 12-month pay tiers
 * - Maternity leave s.41-45 continuous-service eligibility
 * - Mother's Day s.47 (1 paid day/month)
 * - Probation tracking (3m default, 1x 3m extension)
 * - Notice & pay in lieu of notice (with zero-floor cap & shortfall owed)
 */
class EcaLeaveComplianceService
{
    /**
     * ECA s.38 Sick Leave pay breakdown.
     * Short-term (< 12 months / fixed_term <= 12m): 26 working days full, 26 half, rest unpaid.
     * Long-term (permanent or > 12m): 65 working days (~3m) full, 65 half (~3m), rest unpaid.
     *
     * @return array{tier: string, full_pay_days: float, half_pay_days: float, unpaid_days: float, paid_equivalent_days: float}
     */
    public function sickLeaveBreakdown(float $daysAlreadyTakenLast12Months, float $daysRequested, bool $isLongTerm = true): array
    {
        $fullLimit = $isLongTerm ? 65.0 : 26.0;
        $halfLimit = $isLongTerm ? 65.0 : 26.0;

        $remFull = max(0.0, $fullLimit - $daysAlreadyTakenLast12Months);
        $usedBeyondFull = max(0.0, $daysAlreadyTakenLast12Months - $fullLimit);
        $remHalf = max(0.0, $halfLimit - $usedBeyondFull);

        $full = min($daysRequested, $remFull);
        $left = max(0.0, $daysRequested - $full);
        $half = min($left, $remHalf);
        $unpaid = max(0.0, $left - $half);

        return [
            'tier' => $isLongTerm ? 'long_term' : 'short_term',
            'full_pay_days' => round($full, 2),
            'half_pay_days' => round($half, 2),
            'unpaid_days' => round($unpaid, 2),
            'paid_equivalent_days' => round($full + ($half * 0.5), 2),
        ];
    }

    /**
     * ECA s.41-45 Maternity Leave eligibility.
     *
     * @param  string  $type  standard | multiple | stillbirth
     * @return array{weeks_allowed: int, is_paid: bool, requires_return_certificate_if_under_weeks: int, annual_leave_continues_accruing: bool, reason: string}
     */
    public function maternityEligibility(Employee $employee, string $type = 'standard', ?Carbon $asOf = null): array
    {
        $asOf ??= now();
        $monthsService = $employee->hire_date ? (int) Carbon::parse($employee->hire_date)->diffInMonths($asOf) : 0;

        $weeks = match ($type) {
            'multiple' => 18,
            'stillbirth' => 6,
            default => 14,
        };

        $requiredMonths = $type === 'stillbirth' ? 12 : 24;
        $isPaid = $monthsService >= $requiredMonths;

        return [
            'weeks_allowed' => $weeks,
            'is_paid' => $isPaid,
            'requires_return_certificate_if_under_weeks' => 6,
            'annual_leave_continues_accruing' => true,
            'reason' => $isPaid
                ? "Eligible for paid maternity leave ({$monthsService} months continuous service)."
                : "Unpaid unless company elects to pay ({$monthsService}/{$requiredMonths} months required).",
        ];
    }

    /** ECA s.47 Mother's Day entitlement: 1 paid day per calendar month. */
    public function mothersDayDaysPerMonth(): int
    {
        return 1;
    }

    /** Default 3-month probation end date from hire date; optionally extended once by 3 months. */
    public function probationEndDate(Carbon $hireDate, bool $extended = false): Carbon
    {
        return $hireDate->copy()->addMonths($extended ? 6 : 3);
    }

    /**
     * Notice & Pay in Lieu of Notice calculator.
     * Employer termination: basic * days_not_given / 30 (taxed as ordinary emoluments).
     * Employee resignation: notice deduction capped against available pay; shortfall reported as owed.
     *
     * @return array{missing_days: int, notice_pay_earning: float, notice_recovery_deduction: float, employee_shortfall_owed: float}
     */
    public function calculateNotice(
        string $initiatedBy,
        float $monthlyBasic,
        int $noticeRequiredDays,
        int $noticeGivenDays,
        float $availableFinalPay = 0.0
    ): array {
        $missing = max(0, $noticeRequiredDays - $noticeGivenDays);
        $amount = round(($monthlyBasic * $missing) / 30, 2);

        if ($initiatedBy === 'employer') {
            return [
                'missing_days' => $missing,
                'notice_pay_earning' => $amount,
                'notice_recovery_deduction' => 0.0,
                'employee_shortfall_owed' => 0.0,
            ];
        }

        $deduction = $availableFinalPay > 0 ? min($amount, $availableFinalPay) : $amount;
        $shortfall = max(0.0, round($amount - $deduction, 2));

        return [
            'missing_days' => $missing,
            'notice_pay_earning' => 0.0,
            'notice_recovery_deduction' => round($deduction, 2),
            'employee_shortfall_owed' => $shortfall,
        ];
    }
}
