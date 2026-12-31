<?php

namespace App\Services\Payroll;

use App\Models\LeaveLedgerEntry;
use App\Models\PayrollItem;
use App\Models\PayrollRun;
use App\Support\Tenant;

/**
 * Month-end Gratuity Liability & Leave Provision schedules for a PayrollRun.
 * Shows Opening / Accrued / Taken / Paid / Closing in days and ZMW,
 * including revaluation to the employee's current daily rate and zero-floor caps.
 */
class LiabilityScheduleService
{
    /** @return array{period: string, provisional: bool, rows: array<int, array<string, mixed>>, totals: array<string, float>} */
    public function forRun(PayrollRun $run): array
    {
        $run->loadMissing(['items.employee.activeContract']);
        $company = $run->company ?? Tenant::company();
        $rows = [];
        $totals = [
            'gratuity_opening' => 0.0,
            'gratuity_accrued' => 0.0,
            'gratuity_closing' => 0.0,
            'leave_opening_days' => 0.0,
            'leave_accrued_days' => 0.0,
            'leave_taken_days' => 0.0,
            'leave_closing_days' => 0.0,
            'leave_closing_zmw' => 0.0,
        ];

        $periodStart = $run->period.'-01';
        $periodEnd = \Carbon\Carbon::parse($periodStart)->endOfMonth()->toDateString();

        foreach ($run->items as $item) {
            $employee = $item->employee;
            if (! $employee) {
                continue;
            }

            // Gratuity balance up to prior runs + this run's accrual
            $priorGratuity = round((float) PayrollItem::query()
                ->where('employee_id', $employee->id)
                ->where('id', '!=', $item->id)
                ->whereHas('payrollRun', fn ($q) => $q->where('period', '<', $run->period)->whereIn('status', ['approved', 'paid']))
                ->sum('gratuity_accrual'), 2);
            $accruedGratuity = round((float) $item->gratuity_accrual, 2);
            $closingGratuity = max(0.0, round($priorGratuity + $accruedGratuity, 2));

            // Leave balance in days + ZMW revaluation at current daily rate
            $divisor = max(1, $employee->effectiveLeaveDailyDivisor($company));
            $dailyRate = round((float) $item->basic_salary / $divisor, 2);
            $accrualRate = $employee->effectiveLeaveAccrualRate($company);

            $takenDays = round((float) LeaveLedgerEntry::query()
                ->where('employee_id', $employee->id)
                ->where('entry_type', 'taken')
                ->whereBetween('created_at', [$periodStart.' 00:00:00', $periodEnd.' 23:59:59'])
                ->sum('days'), 2);
            $takenDays = abs($takenDays);

            $closingDays = max(0.0, round((float) $employee->annual_leave_balance, 2));
            $accruedDays = $run->isLocked() ? round((float) ($run->leave_accrued_days ?? $accrualRate), 2) : round($accrualRate, 2);
            $openingDays = max(0.0, round($closingDays - $accruedDays + $takenDays, 2));
            $closingZmw = round($closingDays * $dailyRate, 2);

            $rows[] = [
                'employee_name' => $employee->full_name,
                'staff_no' => $employee->staff_no,
                'daily_rate' => $dailyRate,
                'gratuity_opening' => $priorGratuity,
                'gratuity_accrued' => $accruedGratuity,
                'gratuity_closing' => $closingGratuity,
                'leave_opening_days' => $openingDays,
                'leave_accrued_days' => $accruedDays,
                'leave_taken_days' => $takenDays,
                'leave_closing_days' => $closingDays,
                'leave_closing_zmw' => $closingZmw,
            ];

            $totals['gratuity_opening'] += $priorGratuity;
            $totals['gratuity_accrued'] += $accruedGratuity;
            $totals['gratuity_closing'] += $closingGratuity;
            $totals['leave_opening_days'] += $openingDays;
            $totals['leave_accrued_days'] += $accruedDays;
            $totals['leave_taken_days'] += $takenDays;
            $totals['leave_closing_days'] += $closingDays;
            $totals['leave_closing_zmw'] += $closingZmw;
        }

        return [
            'period' => $run->period,
            'provisional' => ! $run->isLocked(),
            'rows' => $rows,
            'totals' => array_map(fn ($v) => round($v, 2), $totals),
        ];
    }
}
