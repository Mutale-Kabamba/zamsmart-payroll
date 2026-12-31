<?php

namespace App\Services\Payroll;

use App\Models\AnomalyFlag;
use App\Models\BankDetailChange;
use App\Services\BankDetailChangeService;
use App\Models\PayrollItem;
use App\Models\PayrollRun;
use Carbon\Carbon;

class AnomalyDetectionService
{
    public function scan(PayrollRun $run): void
    {
        // Clear unresolved flags and re-scan cleanly (preserve resolved notes by code+item if still present)
        $previouslyResolved = $run->anomalyFlags()
            ->whereNotNull('resolved_at')
            ->get()
            ->keyBy(fn (AnomalyFlag $f) => "{$f->code}:{$f->payroll_item_id}");

        $run->anomalyFlags()->delete();

        $run->loadMissing(['statutoryRuleVersion', 'items.employee.activeContract', 'items.lines']);
        $rules = $run->statutoryRuleVersion;
        $company = \App\Support\Tenant::company();
        $minWageSeverity = ($company?->enforce_minimum_wage_as ?? 'blocker') === 'warning' ? 'warning' : 'blocker';
        $cbaScales = \App\Models\CbaWageScale::effectiveOn($run->pay_date ?? now())->get();

        // Previous approved run for variance comparison
        $previousRun = PayrollRun::query()
            ->where('id', '!=', $run->id)
            ->whereIn('status', ['approved', 'paid'])
            ->where('period', '<', $run->period)
            ->where('sequence', 0) // compare month to month, not against bonus / arrears runs
            ->orderByDesc('period')
            ->with('items')
            ->first();

        $previousItemsByEmployee = $previousRun
            ? $previousRun->items->keyBy('employee_id')
            : collect();

        $payDate = $run->pay_date ?? now();
        $recentBankChanges = BankDetailChange::query()
            ->where('status', 'approved')
            ->whereBetween('decided_at', [$payDate->copy()->subDays(BankDetailChangeService::RECENT_DAYS)->startOfDay(), $payDate->copy()->endOfDay()])
            ->get()
            ->filter(fn (BankDetailChange $c) => $c->diff() !== [])
            ->sortByDesc('decided_at')
            ->unique('employee_id')
            ->keyBy('employee_id');

        // Check for duplicate bank/mobile-money accounts across employees in this run
        $accountCounts = $run->items
            ->filter(fn (PayrollItem $item) => ! empty($item->employee->bank_account_no))
            ->groupBy(fn (PayrollItem $item) => strtolower(trim($item->employee->bank_account_no)));

        foreach ($run->items as $item) {
            $employee = $item->employee;
            try {
                $contract = $employee->activeContract?->forRun($run); // minimum wage is compared in kwacha
            } catch (\RuntimeException) {
                $contract = $employee->activeContract;
            }

            // Off-cycle runs list everyone; a payslip with nothing on it is simply left out on approval.
            if ($run->isOffCycle() && (float) $item->gross_pay == 0.0 && (float) $item->total_deductions == 0.0) {
                continue;
            }

            // 1. Blocker: Zero or negative net pay
            if ($item->net_pay <= 0) {
                $this->recordFlag(
                    $run,
                    $item,
                    'blocker',
                    'NEGATIVE_OR_ZERO_NET',
                    'Zero or Negative Net Pay',
                    "{$employee->full_name} has a net pay of ZMW ".number_format($item->net_pay, 2).'. Review deductions or unpaid leave before approving.',
                    $previouslyResolved
                );
            }

            // 2. Compliance: Statutory Minimum Wage / JIC-CBA check (respects Exempt flag, hourly/piece-rate, and employer blocker/warning setting)
            if (! $run->isOffCycle() && $contract) {
                $floor = \App\Support\StatutoryWageSchedule::resolveFloor($employee, $rules, $cbaScales);
                $payBasis = strtolower((string) ($employee->pay_basis ?: 'monthly'));
                $basicSalary = (float) $contract->basic_salary;

                if ($floor['source'] !== 'exempt' && $floor['source'] !== 'none') {
                    if (in_array($payBasis, ['hourly', 'piece_rate'], true) && $floor['hourly'] !== null && $floor['hourly'] > 0) {
                        $effectiveHourly = round($basicSalary / max(1.0, $floor['monthly_hours']), 2);
                        if ($payBasis === 'piece_rate') {
                            $pwService = app(\App\Services\PieceWorkService::class);
                            $loggedHours = $pwService->approvedHoursFor($employee->id, $run->period);
                            $loggedTotal = $pwService->approvedTotalFor($employee->id, $run->period);
                            if ($loggedHours > 0 && $loggedTotal > 0) {
                                $effectiveHourly = round($loggedTotal / $loggedHours, 2);
                            }
                        }
                        if ($effectiveHourly < (float) $floor['hourly']) {
                            $this->recordFlag(
                                $run,
                                $item,
                                $minWageSeverity,
                                'BELOW_MINIMUM_WAGE',
                                'Below Minimum Hourly Wage',
                                "{$employee->full_name} ({$floor['label']}, {$payBasis}) has effective hourly rate ZMW ".number_format($effectiveHourly, 2)
                                .'/hr, below the floor of ZMW '.number_format((float) $floor['hourly'], 2).'/hr.',
                                $previouslyResolved
                            );
                        }
                    } elseif ($floor['monthly'] !== null && $floor['monthly'] > 0 && $basicSalary < (float) $floor['monthly']) {
                        $this->recordFlag(
                            $run,
                            $item,
                            $minWageSeverity,
                            'BELOW_MINIMUM_WAGE',
                            'Below Statutory Minimum Wage',
                            "{$employee->full_name} ({$floor['label']}) has basic salary ZMW ".number_format($basicSalary, 2)
                            .' which is below the floor of ZMW '.number_format((float) $floor['monthly'], 2).'.',
                            $previouslyResolved
                        );
                    }
                }

                // 2b. Non-blocking suggestion for conditional statutory allowances (Housing 30%, Transport K200, Lunch K180, Tool/Machine K150)
                $presentCodes = $item->lines->pluck('code')->filter()->all();
                $suggestions = \App\Support\StatutoryWageSchedule::suggestedAllowances($employee, $contract, $presentCodes);
                if (! empty($suggestions)) {
                    $summary = collect($suggestions)->map(fn ($s) => "{$s['name']} ({$s['amount_label']})")->implode(', ');
                    $this->recordFlag(
                        $run,
                        $item,
                        'info',
                        'SUGGESTED_STATUTORY_ALLOWANCE',
                        'Check Conditional Statutory Allowances',
                        "Verify whether {$employee->full_name} is provided these in kind; otherwise consider adding: {$summary}.",
                        $previouslyResolved
                    );
                }
            }

            // 3. Compliance (Employment Code Act s.68): Written consent for voluntary deductions
            foreach (($item->voluntary_deductions ?? []) as $deduction) {
                if (empty($deduction['consent_signed'])) {
                    $name = $deduction['name'] ?? 'Voluntary deduction';
                    $this->recordFlag(
                        $run,
                        $item,
                        'warning',
                        'MISSING_DEDUCTION_CONSENT',
                        'Missing Written Deduction Consent (ECA s.68)',
                        "{$employee->full_name} has a non-statutory deduction ({$name}) without confirmed written consent.",
                        $previouslyResolved
                    );
                    break;
                }
            }

            // 4. Voluntary deductions exceeding 35% of gross pay
            if ($item->gross_pay > 0 && ($item->voluntary_deductions_total / $item->gross_pay) > 0.35) {
                $pct = round(($item->voluntary_deductions_total / $item->gross_pay) * 100, 1);
                $this->recordFlag(
                    $run,
                    $item,
                    'warning',
                    'HIGH_DEDUCTION_RATIO',
                    'High Voluntary Deduction Ratio',
                    "{$employee->full_name}'s voluntary deductions represent {$pct}% of gross pay.",
                    $previouslyResolved
                );
            }

            // 5. Fraud check: Duplicate bank/mobile-money account
            if (! empty($employee->bank_account_no)) {
                $key = strtolower(trim($employee->bank_account_no));
                if (($accountCounts[$key]?->count() ?? 0) > 1) {
                    $this->recordFlag(
                        $run,
                        $item,
                        'blocker',
                        'DUPLICATE_BANK_ACCOUNT',
                        'Duplicate Payment Account Detected',
                        "Account {$employee->bank_account_no} is shared by multiple employees in this payroll run.",
                        $previouslyResolved
                    );
                }
            }

            // 5b. Payment details changed shortly before pay day (common payroll-fraud pattern)
            $recentChange = $recentBankChanges->get($employee->id);
            if ($recentChange) {
                $this->recordFlag(
                    $run,
                    $item,
                    'warning',
                    'RECENT_BANK_CHANGE',
                    'Payment Details Changed Recently',
                    "{$employee->full_name}'s payment details were changed on {$recentChange->decided_at->format('d M Y')}. Confirm the new account with the employee before paying.",
                    $previouslyResolved
                );
            }

            // 6. Smart Variance: >15% Net Pay jump/drop compared to prior approved run
            $prevItem = $run->isOffCycle() ? null : $previousItemsByEmployee->get($employee->id);
            if ($prevItem && $prevItem->net_pay > 0) {
                $diffPct = (($item->net_pay - $prevItem->net_pay) / $prevItem->net_pay) * 100;
                if (abs($diffPct) >= 15.0) {
                    $direction = $diffPct > 0 ? 'increased' : 'decreased';
                    $this->recordFlag(
                        $run,
                        $item,
                        'warning',
                        'NET_PAY_VARIANCE',
                        'Significant Net Pay Variance',
                        "{$employee->full_name}'s net pay {$direction} by ".number_format(abs($diffPct), 1)
                        ."% compared to {$previousRun->period} (ZMW ".number_format($prevItem->net_pay, 2)
                        .' → ZMW '.number_format($item->net_pay, 2).').',
                        $previouslyResolved
                    );
                }
            }

            // 7. Overtime spike (>40 hours/month)
            $totalOt = $item->overtime_normal_hours + $item->overtime_holiday_hours;
            if ($totalOt > 40) {
                $this->recordFlag(
                    $run,
                    $item,
                    'warning',
                    'OVERTIME_SPIKE',
                    'High Overtime Hours Logged',
                    "{$employee->full_name} has {$totalOt} overtime hours logged this month. Verify against timesheets.",
                    $previouslyResolved
                );
            }

            // 8. Missing Statutory IDs (TPIN / NAPSA SSN / NHIMA) — suppress NAPSA SSN when legally exempt
            $missingIds = array_filter([
                empty($employee->tpin) ? 'TPIN' : null,
                (! $employee->napsa_exempt && empty($employee->napsa_ssn)) ? 'NAPSA SSN' : null,
                empty($employee->nhima_number) ? 'NHIMA #' : null,
            ]);
            if (! empty($missingIds)) {
                $this->recordFlag(
                    $run,
                    $item,
                    'warning',
                    'MISSING_STATUTORY_ID',
                    'Missing Statutory Identifier',
                    "{$employee->full_name} is missing: ".implode(', ', $missingIds).'. Needed for ZRA/NAPSA/NHIMA returns.',
                    $previouslyResolved
                );
            }

            // 8b. NAPSA Exemption Verification (warning — non-blocking)
            if ($employee->napsa_exempt) {
                $missingProof = array_filter([
                    empty($employee->napsa_exemption_category) ? 'exemption category' : null,
                    empty($employee->napsa_exemption_ref) ? 'reference / fund number' : null,
                    empty($employee->napsa_exemption_document_id) ? 'supporting proof document' : null,
                ]);
                if (! empty($missingProof)) {
                    $this->recordFlag(
                        $run,
                        $item,
                        'warning',
                        'NAPSA_EXEMPT_UNVERIFIED',
                        'NAPSA Exemption Missing Proof',
                        "{$employee->full_name} is marked NAPSA Exempt without: ".implode(', ', $missingProof).'. Private occupational schemes do not exempt staff from NAPSA.',
                        $previouslyResolved
                    );
                }

                if (
                    in_array($employee->napsa_exemption_category, \App\Models\Employee::PRE_2000_EXEMPTION_CATEGORIES, true)
                    && $employee->napsa_exemption_scheme_joined_at
                    && $employee->napsa_exemption_scheme_joined_at->toDateString() >= \App\Models\Employee::NAPSA_CUTOFF_DATE
                ) {
                    $this->recordFlag(
                        $run,
                        $item,
                        'warning',
                        'NAPSA_EXEMPT_DATE_CHECK',
                        'Verify Pre-2000 NAPSA Exemption Date',
                        "{$employee->full_name} joined the statutory scheme on {$employee->napsa_exemption_scheme_joined_at->format('d M Y')} (on/after 1 Feb 2000). Confirm formal exemption order.",
                        $previouslyResolved
                    );
                }
            } elseif ($employee->hire_date && $employee->hire_date->toDateString() < \App\Models\Employee::NAPSA_CUTOFF_DATE) {
                $this->recordFlag(
                    $run,
                    $item,
                    'info',
                    'NAPSA_PRE2000_CHECK',
                    'Pre-2000 Hire — Verify NAPSA Status',
                    "{$employee->full_name} was hired before Feb 2000 ({$employee->hire_date->format('d M Y')}). Confirm whether they belong to an exempted pre-2000 PSPF/LASF scheme.",
                    $previouslyResolved
                );
            }

            // 9. Fixed-term contract or Internship expiring within 90 days
            if ($contract && in_array($contract->contract_type, ['fixed_term', 'internship'], true) && $contract->end_date) {
                $daysToExpiry = Carbon::parse($run->pay_date)->diffInDays($contract->end_date, false);
                if ($daysToExpiry >= 0 && $daysToExpiry <= 90) {
                    $isIntern = $contract->contract_type === 'internship';
                    $severity = $daysToExpiry <= 30 ? 'warning' : 'info';
                    $this->recordFlag(
                        $run,
                        $item,
                        $severity,
                        $isIntern ? 'INTERNSHIP_ENDING_SOON' : 'CONTRACT_EXPIRING_SOON',
                        $isIntern ? "Internship Ending in {$daysToExpiry}d" : "Contract Expiring in {$daysToExpiry}d",
                        $isIntern
                            ? "{$employee->full_name}'s internship ends on {$contract->end_date->format('d M Y')}. Decide whether to conclude or convert to Fixed-Term / Permanent."
                            : "{$employee->full_name}'s fixed-term contract ends on {$contract->end_date->format('d M Y')}. Prepare gratuity & accrued leave payout.",
                        $previouslyResolved
                    );
                }
            }

            // 9b. Academic Attachment marked exempt without a linked institution letter
            if ($contract && $contract->isAcademicAttachment()
                && ($employee->napsa_exempt || $employee->is_wage_exempt)
                && empty($contract->attachment_letter_document_id)
                && empty($employee->napsa_exemption_document_id)) {
                $this->recordFlag(
                    $run,
                    $item,
                    'warning',
                    'INTERN_LETTER_MISSING',
                    'Internship Exemption Missing Attachment Letter',
                    "{$employee->full_name} is exempted as an Academic Attachment without a linked University / College letter. Attach the letter to support the exemption.",
                    $previouslyResolved
                );
            }
        }
    }

    private function recordFlag(
        PayrollRun $run,
        PayrollItem $item,
        string $severity,
        string $code,
        string $title,
        string $message,
        $previouslyResolved
    ): void {
        $prev = $previouslyResolved->get("{$code}:{$item->id}");

        AnomalyFlag::create([
            'payroll_run_id' => $run->id,
            'payroll_item_id' => $item->id,
            'employee_id' => $item->employee_id,
            'severity' => $severity,
            'code' => $code,
            'title' => $title,
            'message' => $message,
            'resolved_at' => $prev?->resolved_at,
            'resolved_by' => $prev?->resolved_by,
            'resolution_note' => $prev?->resolution_note,
        ]);
    }
}
