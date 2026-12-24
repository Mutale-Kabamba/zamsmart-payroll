<?php

namespace App\Services\Payroll;

use App\Models\CompanyProfile;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\PayrollItem;
use App\Models\PayrollRun;
use App\Models\StatutoryRuleVersion;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class PayrollRunService
{
    public function __construct(
        private readonly PayrollCalculatorService $calculator,
        private readonly AnomalyDetectionService $anomalyDetector,
    ) {}

    public function createDraftRun(string $period, ?string $payDate = null, ?string $notes = null): PayrollRun
    {
        return DB::transaction(function () use ($period, $payDate, $notes) {
            $periodStart = Carbon::createFromFormat('Y-m', $period)->startOfMonth();
            $periodEnd = $periodStart->copy()->endOfMonth();
            $company = CompanyProfile::current();

            $resolvedPayDate = $payDate
                ? Carbon::parse($payDate)
                : $periodStart->copy()->day(min($company->pay_day, $periodStart->daysInMonth));

            $rules = StatutoryRuleVersion::activeForDate($resolvedPayDate->toDateString());
            if (! $rules) {
                throw new RuntimeException('No active statutory rule version found. Configure Zambia statutory rules first.');
            }

            $run = PayrollRun::create([
                'period' => $period,
                'pay_date' => $resolvedPayDate->toDateString(),
                'statutory_rule_version_id' => $rules->id,
                'status' => 'draft',
                'notes' => $notes,
            ]);

            $employees = Employee::query()
                ->where('status', 'active')
                ->with('activeContract')
                ->orderBy('staff_no')
                ->get();

            foreach ($employees as $employee) {
                if (! $employee->activeContract) {
                    continue;
                }

                // Auto-pull approved unpaid leave days falling in this payroll month
                $unpaidLeaveDays = (float) LeaveRequest::query()
                    ->where('employee_id', $employee->id)
                    ->where('status', 'approved')
                    ->where('is_paid', false)
                    ->whereDate('start_date', '<=', $periodEnd)
                    ->whereDate('end_date', '>=', $periodStart)
                    ->sum('days');

                $calculated = $this->calculator->calculate(
                    $employee->activeContract,
                    $rules,
                    $company,
                    [
                        'unpaid_leave_days' => $unpaidLeaveDays,
                    ]
                );

                PayrollItem::create(array_merge($calculated, [
                    'payroll_run_id' => $run->id,
                    'employee_id' => $employee->id,
                ]));
            }

            $this->refreshTotals($run);
            $this->anomalyDetector->scan($run);

            return $run->fresh(['items.employee', 'anomalyFlags']);
        });
    }

    /**
     * Update variable inputs on a single draft payroll item and recalculate.
     *
     * @param  array<string, mixed>  $inputs
     */
    public function updateItem(PayrollItem $item, array $inputs): PayrollItem
    {
        $run = $item->payrollRun;
        if ($run->isLocked()) {
            throw new RuntimeException('Cannot edit a finalized payroll run.');
        }

        return DB::transaction(function () use ($item, $run, $inputs) {
            $employee = $item->employee()->with('activeContract')->firstOrFail();
            $rules = $run->statutoryRuleVersion;
            $company = CompanyProfile::current();

            $calculated = $this->calculator->calculate($employee->activeContract, $rules, $company, $inputs);
            $item->update($calculated);

            $this->refreshTotals($run);
            $this->anomalyDetector->scan($run);

            return $item->fresh();
        });
    }

    public function refreshTotals(PayrollRun $run): void
    {
        $items = $run->items()->get();

        $totalGross = round((float) $items->sum('gross_pay'), 2);
        $totalPaye = round((float) $items->sum('paye'), 2);
        $totalNapsaEmp = round((float) $items->sum('napsa_employee'), 2);
        $totalNapsaEr = round((float) $items->sum('napsa_employer'), 2);
        $totalNhimaEmp = round((float) $items->sum('nhima_employee'), 2);
        $totalNhimaEr = round((float) $items->sum('nhima_employer'), 2);
        $totalSdl = round((float) $items->sum('sdl_employer'), 2);
        $totalWcfcb = round((float) $items->sum('wcfcb_employer'), 2);
        $totalDeductions = round((float) $items->sum('total_deductions'), 2);
        $totalNet = round((float) $items->sum('net_pay'), 2);
        $totalEmployerCost = round($totalGross + $totalNapsaEr + $totalNhimaEr + $totalSdl + $totalWcfcb, 2);

        $run->update([
            'total_gross' => $totalGross,
            'total_paye' => $totalPaye,
            'total_napsa_employee' => $totalNapsaEmp,
            'total_napsa_employer' => $totalNapsaEr,
            'total_nhima_employee' => $totalNhimaEmp,
            'total_nhima_employer' => $totalNhimaEr,
            'total_sdl' => $totalSdl,
            'total_wcfcb' => $totalWcfcb,
            'total_deductions' => $totalDeductions,
            'total_net' => $totalNet,
            'total_employer_cost' => $totalEmployerCost,
        ]);
    }

    public function approveRun(PayrollRun $run, User $approver): PayrollRun
    {
        if ($run->isLocked()) {
            throw new RuntimeException('Payroll run is already approved.');
        }

        $unresolvedBlockers = $run->anomalyFlags()
            ->where('severity', 'blocker')
            ->whereNull('resolved_at')
            ->count();

        if ($unresolvedBlockers > 0) {
            throw new RuntimeException("Cannot approve payroll: {$unresolvedBlockers} unresolved blocker alert(s) must be resolved first.");
        }

        return DB::transaction(function () use ($run, $approver) {
            $run->load(['items.employee.activeContract', 'statutoryRuleVersion']);
            $company = CompanyProfile::current();
            $leaveAccrual = (float) $run->statutoryRuleVersion->annual_leave_days_per_month;

            foreach ($run->items as $item) {
                $employee = $item->employee;

                // Accrue statutory annual leave (min 2 days/month under Employment Code Act)
                $employee->increment('annual_leave_balance', $leaveAccrual);
                $employee->refresh();

                // Freeze immutable payslip snapshot
                $item->update([
                    'snapshot' => [
                        'company' => $company->only(['name', 'tpin', 'napsa_employer_no', 'nhima_employer_no', 'address', 'email', 'phone']),
                        'employee' => $employee->only(['staff_no', 'full_name', 'nrc_number', 'tpin', 'napsa_ssn', 'nhima_number', 'job_title', 'department', 'bank_name', 'bank_account_no', 'annual_leave_balance']),
                        'rule_version' => $run->statutoryRuleVersion->name,
                        'period' => $run->period,
                        'pay_date' => $run->pay_date->toDateString(),
                    ],
                ]);
            }

            $run->update([
                'status' => 'approved',
                'approved_by' => $approver->id,
                'approved_at' => now(),
            ]);

            return $run->fresh();
        });
    }
}
