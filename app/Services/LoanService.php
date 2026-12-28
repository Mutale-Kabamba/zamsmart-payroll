<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Employee;
use App\Models\EmployeeLoan;
use App\Models\LoanRepayment;
use App\Models\PayrollItem;
use App\Models\PayrollRun;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Salary advances and staff loans.
 *
 * Flow: requested (HR or the employee in the portal) → approved by an admin → a "LOAN#id" deduction
 * is added to each payroll run from the start month → when the run is approved the repayment is
 * recorded and the balance drops → settled automatically at zero. Early payoffs are recorded by hand.
 */
class LoanService
{
    /**
     * @param  array{employee_id: int, type: string, principal: float|string, instalment?: float|string|null, months?: int|string|null, start_period: string, reason?: string|null, consent_signed?: bool}  $data
     */
    public function request(array $data, User $by): EmployeeLoan
    {
        $principal = round((float) $data['principal'], 2);
        $instalment = ! empty($data['instalment'])
            ? round((float) $data['instalment'], 2)
            : round($principal / max(1, (int) ($data['months'] ?? 1)), 2);

        if ($principal <= 0 || $instalment <= 0) {
            throw new RuntimeException('Enter an amount and a monthly instalment greater than zero.');
        }

        $loan = EmployeeLoan::create([
            'employee_id' => $data['employee_id'],
            'type' => $data['type'],
            'principal' => $principal,
            'instalment' => min($instalment, $principal),
            'balance' => $principal,
            'start_period' => $data['start_period'],
            'reason' => $data['reason'] ?? null,
            'consent_signed' => (bool) ($data['consent_signed'] ?? false),
            'status' => 'pending',
            'requested_by' => $by->id,
        ]);

        ActivityLog::record('loans', "Requested {$loan->typeLabel()} of K".number_format($principal, 2)." for {$loan->employee->full_name}", route('loans.index'));

        // The employer's approval chain decides who approves. Staff approve the steps they may
        // approve straight away (by default an admin's own request is approved at once, as before).
        app(ApprovalService::class)->start($loan, $by, autoApprove: $by->isEmployerStaff());

        return $loan->fresh();
    }

    public function approve(EmployeeLoan $loan, User $by, ?string $note = null): void
    {
        $this->ensureStatus($loan, 'pending');
        $loan->update(['status' => 'active', 'approved_by' => $by->id, 'approved_at' => now(), 'decision_note' => $note]);
        ActivityLog::record('loans', "Approved {$loan->typeLabel()} of K".number_format($loan->principal, 2)." for {$loan->employee->full_name}", route('loans.index'));

        app(\App\Services\WhatsApp\WhatsAppNotificationService::class)->notifyDecision(
            $loan->employee,
            "{$loan->typeLabel()} of ZMW ".number_format($loan->principal, 2),
            'approved',
            $note
        );
    }

    public function reject(EmployeeLoan $loan, User $by, string $note): void
    {
        $this->ensureStatus($loan, 'pending');
        $loan->update(['status' => 'rejected', 'approved_by' => $by->id, 'approved_at' => now(), 'decision_note' => $note]);
        ActivityLog::record('loans', "Declined {$loan->typeLabel()} for {$loan->employee->full_name}", route('loans.index'));

        app(\App\Services\WhatsApp\WhatsAppNotificationService::class)->notifyDecision(
            $loan->employee,
            "{$loan->typeLabel()} of ZMW ".number_format($loan->principal, 2),
            'declined',
            $note
        );
    }

    public function cancel(EmployeeLoan $loan): void
    {
        if (! in_array($loan->status, ['pending', 'active'], true) || ($loan->status === 'active' && $loan->repayments()->exists())) {
            throw new RuntimeException('Only loans with no repayments yet can be cancelled. Record an early payoff instead.');
        }
        $loan->update(['status' => 'cancelled']);
        ActivityLog::record('loans', "Cancelled {$loan->typeLabel()} for {$loan->employee->full_name}", route('loans.index'));
    }

    /** Employee repays (part of) the balance outside payroll, e.g. cash or bank transfer. */
    public function recordEarlyPayoff(EmployeeLoan $loan, float $amount, User $by, ?string $note = null): void
    {
        $this->ensureStatus($loan, 'active');
        $amount = round($amount, 2);
        if ($amount <= 0) {
            throw new RuntimeException('Enter an amount greater than zero.');
        }
        if ($amount > round($loan->balance, 2)) {
            throw new RuntimeException('That is more than the K'.number_format($loan->balance, 2).' still owed.');
        }

        DB::transaction(function () use ($loan, $amount, $by, $note) {
            $this->move($loan, $amount, 'early_payoff', null, $by, $note);
        });
        ActivityLog::record('loans', 'Recorded early payoff of K'.number_format($amount, 2)." for {$loan->employee->full_name}", route('loans.index'));
    }

    /**
     * Deduction lines for a new draft payslip: one per active loan due from this period.
     *
     * @return array<int, array<string, mixed>>
     */
    public function payrollLines(Employee $employee, string $period): array
    {
        return EmployeeLoan::query()
            ->where('employee_id', $employee->id)
            ->where('status', 'active')
            ->where('start_period', '<=', $period)
            ->where('balance', '>', 0)
            ->orderBy('id')
            ->get()
            ->map(fn (EmployeeLoan $loan) => [
                'pay_component_id' => null,
                'category' => 'deduction',
                'code' => $loan->lineCode(),
                'name' => $loan->typeLabel().' repayment',
                'calculation_type' => 'fixed',
                'rate' => round(min($loan->instalment, $loan->balance), 2),
                'quantity' => 1,
                'is_taxable' => false,
                'is_pro_rata' => false,
                'consent_signed' => $loan->consent_signed,
                'source' => 'one_off',
                'save_to_contract' => false,
                'notes' => 'Balance before this payslip: K'.number_format($loan->balance, 2),
            ])
            ->all();
    }

    /** Called inside PayrollRunService::approveRun: records each LOAN# deduction against its loan. */
    public function recordPayrollRepayments(PayrollRun $run, User $by): void
    {
        foreach ($run->items as $item) {
            foreach ($item->lines as $line) {
                $loanId = EmployeeLoan::idFromLineCode($line->code);
                if (! $loanId || $line->category !== 'deduction' || (float) $line->amount <= 0) {
                    continue;
                }
                $loan = EmployeeLoan::where('employee_id', $item->employee_id)->lockForUpdate()->find($loanId);
                if (! $loan || $loan->status !== 'active') {
                    continue;
                }
                $this->move($loan, min((float) $line->amount, $loan->balance), 'payroll', $item, $by, "Payroll {$run->period}");
            }
        }
    }

    /** Undo the repayments a run recorded (used when an approved run is reopened). */
    public function reversePayrollRepayments(PayrollRun $run, User $by): void
    {
        $repayments = LoanRepayment::query()
            ->whereIn('payroll_item_id', $run->items()->select('id'))
            ->where('type', 'payroll')
            ->get();

        foreach ($repayments as $repayment) {
            $loan = EmployeeLoan::lockForUpdate()->find($repayment->employee_loan_id);
            if ($loan) {
                $this->move($loan, -$repayment->amount, 'reversal', null, $by, "Payroll {$run->period} reopened");
            }
            $repayment->update(['type' => 'reversed_payroll']);
        }
    }

    /**
     * Balances to print on a payslip: after this payslip's deductions.
     *
     * @return array<int, array{label: string, deducted: float, balance: float}>
     */
    public function payslipBalances(PayrollItem $item): array
    {
        $lines = $item->relationLoaded('lines') ? $item->lines : $item->lines()->get();
        $rows = [];
        foreach ($lines as $line) {
            $loanId = EmployeeLoan::idFromLineCode($line->code);
            if (! $loanId || ! ($loan = EmployeeLoan::find($loanId))) {
                continue;
            }
            $recorded = LoanRepayment::where('payroll_item_id', $item->id)->where('employee_loan_id', $loanId)->where('type', 'payroll')->first();
            $rows[] = [
                'label' => $loan->typeLabel(),
                'deducted' => (float) $line->amount,
                'balance' => $recorded ? $recorded->balance_after : max(0, round($loan->balance - (float) $line->amount, 2)),
            ];
        }

        return $rows;
    }

    private function move(EmployeeLoan $loan, float $amount, string $type, ?PayrollItem $item, User $by, ?string $note): void
    {
        $balance = round(max(0, $loan->balance - $amount), 2);

        LoanRepayment::create([
            'company_profile_id' => $loan->company_profile_id,
            'employee_loan_id' => $loan->id,
            'payroll_item_id' => $item?->id,
            'type' => $type,
            'amount' => round($amount, 2),
            'balance_after' => $balance,
            'note' => $note,
            'recorded_by' => $by->id,
        ]);

        $loan->update([
            'balance' => $balance,
            'status' => $balance <= 0 ? 'settled' : 'active',
            'settled_at' => $balance <= 0 ? now() : null,
        ]);
    }

    private function ensureStatus(EmployeeLoan $loan, string $status): void
    {
        if ($loan->status !== $status) {
            throw new RuntimeException("This {$loan->typeLabel()} is {$loan->statusLabel()}, so that can't be done.");
        }
    }
}
