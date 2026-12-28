<?php

namespace App\Services\Payroll;

use App\Models\AnomalyFlag;
use App\Models\BankDetailChange;
use App\Models\Employee;
use App\Models\EmployeeLoan;
use App\Models\LeaveRequest;
use App\Models\PayrollRun;
use App\Models\User;
use App\Services\ApprovalService;
use App\Services\ComplianceService;
use App\Support\Tenant;
use Carbon\Carbon;
use Illuminate\Support\Str;

/**
 * Zero-latency, deterministic Smart Payroll Assistant ("Ask ZamSmart").
 * Answers plain-English HR/payroll questions directly from live tenant data,
 * runs pre-flight payroll health checks, and surfaces one-click actions.
 * No external AI API required — zero hallucination, instant, works on all plans.
 */
class SmartAssistantService
{
    /** @return array<int, string> */
    public function quickPrompts(): array
    {
        return [
            'How is our payroll health right now?',
            'Summarize our latest payroll run',
            'Compare our last two payroll runs',
            'How much PAYE, NAPSA & NHIMA do we owe?',
            'Which employees have missing NRC, TPIN or bank details?',
            'Who has active loans and total balance?',
            'Show pending leave requests',
            'Headcount by department',
        ];
    }

    /**
     * Pre-flight Payroll Health Score (0-100) for the active company.
     *
     * @return array{score: int, grade: string, tone: string, summary: string, checks: array<int, array{label: string, status: string, detail: string, action_label?: string, action_url?: string}>}
     */
    public function healthCheck(): array
    {
        $employees = Employee::query()->where('status', 'active')->with('activeContract')->get();
        $activeCount = $employees->count();

        $checks = [];
        $score = 100;

        // 1. Active roster
        if ($activeCount === 0) {
            $checks[] = [
                'label' => 'Active employees',
                'status' => 'warn',
                'detail' => 'No active employees found yet. Add or import staff to run payroll.',
                'action_label' => 'Add Employee',
                'action_url' => route('employees.create'),
            ];
            $score -= 30;
        } else {
            $checks[] = [
                'label' => 'Active employees',
                'status' => 'ok',
                'detail' => "{$activeCount} active ".Str::plural('employee', $activeCount).' on roster.',
            ];
        }

        // 2. Statutory IDs (NRC / TPIN / NAPSA SSN)
        $missingIds = $employees->filter(fn (Employee $e) => blank($e->nrc_number) || blank($e->tpin) || (! $e->napsa_exempt && blank($e->napsa_ssn)));
        if ($activeCount > 0 && $missingIds->isNotEmpty()) {
            $penalty = min(20, $missingIds->count() * 5);
            $score -= $penalty;
            $checks[] = [
                'label' => 'Statutory IDs (NRC / TPIN / SSN)',
                'status' => 'warn',
                'detail' => "{$missingIds->count()} ".Str::plural('employee is', $missingIds->count()).' missing an NRC, TPIN, or NAPSA SSN.',
                'action_label' => 'Review Employees',
                'action_url' => route('employees.index'),
            ];
        } elseif ($activeCount > 0) {
            $checks[] = [
                'label' => 'Statutory IDs (NRC / TPIN / SSN)',
                'status' => 'ok',
                'detail' => 'All active employees have complete NRC, TPIN & NAPSA details.',
            ];
        }

        // 3. Payment details (skip cash)
        $missingPay = $employees->filter(fn (Employee $e) => ($e->payment_method ?? 'bank') !== 'cash' && blank($e->bank_account_no));
        if ($activeCount > 0 && $missingPay->isNotEmpty()) {
            $penalty = min(20, $missingPay->count() * 5);
            $score -= $penalty;
            $checks[] = [
                'label' => 'Bank / Mobile Money details',
                'status' => 'warn',
                'detail' => "{$missingPay->count()} ".Str::plural('employee is', $missingPay->count()).' missing an account or mobile money number.',
                'action_label' => 'Fix Payouts',
                'action_url' => route('employees.index'),
            ];
        } elseif ($activeCount > 0) {
            $checks[] = [
                'label' => 'Bank / Mobile Money details',
                'status' => 'ok',
                'detail' => 'All non-cash employees have payout details configured.',
            ];
        }

        // 4. Active contracts
        $missingContract = $employees->filter(fn (Employee $e) => ! $e->activeContract || (float) $e->activeContract->basic_salary <= 0);
        if ($activeCount > 0 && $missingContract->isNotEmpty()) {
            $penalty = min(20, $missingContract->count() * 5);
            $score -= $penalty;
            $checks[] = [
                'label' => 'Active contracts & salaries',
                'status' => 'fail',
                'detail' => "{$missingContract->count()} ".Str::plural('employee has', $missingContract->count()).' no active contract or basic salary.',
                'action_label' => 'Update Staff',
                'action_url' => route('employees.index'),
            ];
        } elseif ($activeCount > 0) {
            $checks[] = [
                'label' => 'Active contracts & salaries',
                'status' => 'ok',
                'detail' => 'Every active employee has a valid salary contract.',
            ];
        }

        // 5. Open payroll blockers / anomalies
        $blockers = AnomalyFlag::query()->whereNull('resolved_at')->where('severity', 'blocker')->count();
        $warnings = AnomalyFlag::query()->whereNull('resolved_at')->where('severity', '!=', 'blocker')->count();
        if ($blockers > 0) {
            $score -= min(25, $blockers * 10);
            $checks[] = [
                'label' => 'Payroll anomalies',
                'status' => 'fail',
                'detail' => "{$blockers} blocking ".Str::plural('alert', $blockers).($warnings ? " and {$warnings} ".Str::plural('warning', $warnings) : '').' unresolved.',
                'action_label' => 'Open Payroll Runs',
                'action_url' => route('payroll.index'),
            ];
        } elseif ($warnings > 0) {
            $score -= min(10, $warnings * 2);
            $checks[] = [
                'label' => 'Payroll anomalies',
                'status' => 'warn',
                'detail' => "{$warnings} unresolved ".Str::plural('warning', $warnings).' (no blockers).',
                'action_label' => 'Review Runs',
                'action_url' => route('payroll.index'),
            ];
        } else {
            $checks[] = [
                'label' => 'Payroll anomalies',
                'status' => 'ok',
                'detail' => 'No unresolved anomalies or blockers.',
            ];
        }

        // 6. Pending approvals backlog
        $pendingLeave = LeaveRequest::query()->where('status', 'pending')->count();
        $pendingLoans = EmployeeLoan::query()->where('status', 'pending')->count();
        $pendingBanks = BankDetailChange::query()->where('status', 'pending')->count();
        $pendingTotal = $pendingLeave + $pendingLoans + $pendingBanks;
        if ($pendingTotal > 0) {
            $checks[] = [
                'label' => 'Pending requests',
                'status' => 'warn',
                'detail' => "{$pendingTotal} waiting ({$pendingLeave} leave, {$pendingLoans} loan, {$pendingBanks} bank change).",
                'action_label' => 'Open Approvals',
                'action_url' => route('approvals.index'),
            ];
        } else {
            $checks[] = [
                'label' => 'Pending requests',
                'status' => 'ok',
                'detail' => 'All leave, loan, and bank change requests are cleared.',
            ];
        }

        $score = max(0, min(100, $score));
        [$grade, $tone, $summary] = match (true) {
            $score >= 90 => ['Excellent', 'teal', 'Your payroll is clean, compliant, and ready to run.'],
            $score >= 70 => ['Good', 'blue', 'Minor data gaps remain — review the warnings below before finalizing.'],
            $score >= 50 => ['Needs Attention', 'amber', 'A few statutory or contract gaps could delay your next payroll.'],
            default => ['At Risk', 'rose', 'Critical items need attention before you can safely run payroll.'],
        };

        return [
            'score' => $score,
            'grade' => $grade,
            'tone' => $tone,
            'summary' => $summary,
            'checks' => $checks,
        ];
    }

    /**
     * Interpret a natural-language question and return a structured instant answer.
     *
     * @return array{question: string, title: string, summary: string, metrics: array<int, array{label: string, value: string}>, columns: array<int, string>, rows: array<int, array<int, string>>, actions: array<int, array{label: string, url: string}>, suggestions: array<int, string>}
     */
    public function ask(string $question, ?User $user = null): array
    {
        $q = Str::lower(trim($question));

        // 1. Health / Readiness check
        if ($this->matches($q, ['health', 'ready', 'readiness', 'audit', 'pre-flight', 'preflight', 'score', 'check'])) {
            $health = $this->healthCheck();

            return $this->response(
                $question,
                "Payroll Health Score: {$health['score']}/100 ({$health['grade']})",
                $health['summary'],
                [
                    ['label' => 'Health Score', 'value' => "{$health['score']}/100"],
                    ['label' => 'Status', 'value' => $health['grade']],
                    ['label' => 'Checks Passed', 'value' => collect($health['checks'])->where('status', 'ok')->count().' / '.count($health['checks'])],
                ],
                ['Check', 'Status', 'Details'],
                collect($health['checks'])->map(fn ($c) => [
                    $c['label'],
                    strtoupper($c['status']),
                    $c['detail'],
                ])->all(),
                [
                    ['label' => 'Open Payroll Runs', 'url' => route('payroll.index')],
                    ['label' => 'View Employees', 'url' => route('employees.index')],
                ]
            );
        }

        // 2. Compare last two runs / why did payroll change
        if ($this->matches($q, ['compare', 'variance', 'change', 'difference', 'last two', 'previous month', 'why did'])) {
            return $this->compareRuns($question);
        }

        // 3. Statutory totals (PAYE / NAPSA / NHIMA / SDL / WCFCB / owe / tax)
        if ($this->matches($q, ['paye', 'napsa', 'nhima', 'sdl', 'wcfcb', 'tax', 'statutory', 'owe', 'remit', 'zra', 'deadline', 'due'])) {
            return $this->statutorySummary($question);
        }

        // 4. Missing NRC / TPIN / SSN / Bank / Mobile money / incomplete
        if ($this->matches($q, ['missing', 'incomplete', 'without', 'no bank', 'no nrc', 'no tpin', 'no ssn', 'fix'])) {
            return $this->missingDataReport($question);
        }

        // 5. Loans & advances
        if ($this->matches($q, ['loan', 'advance', 'debt', 'repay', 'balance'])) {
            return $this->loanSummary($question);
        }

        // 6. Leave requests
        if ($this->matches($q, ['leave', 'absent', 'off', 'vacation', 'sick'])) {
            return $this->leaveSummary($question);
        }

        // 7. Pending approvals / alerts / anomalies
        if ($this->matches($q, ['approval', 'approve', 'pending', 'waiting', 'alert', 'anomaly', 'blocker', 'queue'])) {
            return $this->approvalsSummary($question, $user);
        }

        // 8. Headcount / departments / how many employees
        if ($this->matches($q, ['headcount', 'department', 'how many', 'roster', 'staff count', 'employees by'])) {
            return $this->headcountSummary($question);
        }

        // 9. Latest payroll summary / net pay / gross pay / cost to company
        if ($this->matches($q, ['payroll', 'net pay', 'gross', 'wage bill', 'total cost', 'latest', 'last run', 'summary', 'spent'])) {
            return $this->latestPayrollSummary($question);
        }

        // 10. Specific employee lookup by name or staff no
        $employeeMatch = $this->findEmployeeFromQuestion($q);
        if ($employeeMatch) {
            return $this->employeeSnapshot($question, $employeeMatch);
        }

        // Fallback: helpful overview + suggestions
        $latest = PayrollRun::query()->orderByDesc('period')->orderByDesc('id')->first();
        $activeCount = Employee::query()->where('status', 'active')->count();

        return $this->response(
            $question,
            'Here is what I found for your company',
            "I didn't recognize a specific question there, so here's a quick snapshot. Try asking about your latest payroll, comparing two months, PAYE/NAPSA totals, missing IDs, loans, leave, or a specific employee's name.",
            [
                ['label' => 'Active Staff', 'value' => (string) $activeCount],
                ['label' => 'Latest Run', 'value' => $latest?->period ?? 'None yet'],
                ['label' => 'Latest Net Pay', 'value' => $latest ? 'K'.number_format((float) $latest->total_net, 2) : 'K0.00'],
            ],
            [],
            [],
            [
                ['label' => 'Payroll Runs', 'url' => route('payroll.index')],
                ['label' => 'Employees', 'url' => route('employees.index')],
                ['label' => 'Statutory Returns', 'url' => route('compliance.index')],
            ]
        );
    }

    private function latestPayrollSummary(string $question): array
    {
        $run = PayrollRun::query()->where('sequence', 0)->orderByDesc('period')->orderByDesc('id')->first()
            ?? PayrollRun::query()->orderByDesc('period')->orderByDesc('id')->first();

        if (! $run) {
            return $this->response(
                $question,
                'No payroll runs yet',
                'You have not created a payroll run yet. Once you create a run, I can summarize totals, variances, and statutory liabilities instantly.',
                [['label' => 'Total Runs', 'value' => '0']],
                [],
                [],
                [['label' => 'Create Payroll Run', 'url' => route('payroll.index')]]
            );
        }

        $insights = app(PayrollInsightsService::class)->forRun($run);

        return $this->response(
            $question,
            "Latest Payroll Summary ({$run->period})",
            $insights['notes'] ? implode(' ', $insights['notes']) : "Run status is {$run->status}. Total cost to company is K".number_format((float) $run->total_employer_cost, 2).'.',
            [
                ['label' => 'Status', 'value' => Str::headline($run->status)],
                ['label' => 'Headcount', 'value' => (string) $insights['headcount']],
                ['label' => 'Gross Pay', 'value' => 'K'.number_format((float) $run->total_gross, 2)],
                ['label' => 'Net Pay', 'value' => 'K'.number_format((float) $run->total_net, 2)],
                ['label' => 'Total Employer Cost', 'value' => 'K'.number_format((float) $run->total_employer_cost, 2)],
            ],
            ['Line Item', 'Amount (ZMW)'],
            [
                ['PAYE (ZRA)', 'K'.number_format((float) $run->total_paye, 2)],
                ['NAPSA (Employee + Employer)', 'K'.number_format((float) $run->total_napsa_employee + (float) $run->total_napsa_employer, 2)],
                ['NHIMA (Employee + Employer)', 'K'.number_format((float) $run->total_nhima_employee + (float) $run->total_nhima_employer, 2)],
                ['SDL (Skills Dev. Levy)', 'K'.number_format((float) $run->total_sdl, 2)],
                ['WCFCB', 'K'.number_format((float) $run->total_wcfcb, 2)],
            ],
            [
                ['label' => "Open {$run->period} Run", 'url' => route('payroll.show', $run)],
                ['label' => 'Statutory Returns', 'url' => route('compliance.index')],
            ]
        );
    }

    private function compareRuns(string $question): array
    {
        $run = PayrollRun::query()->where('sequence', 0)->orderByDesc('period')->orderByDesc('id')->first();

        if (! $run) {
            return $this->latestPayrollSummary($question);
        }

        $insights = app(PayrollInsightsService::class)->forRun($run);
        $prev = $insights['previous'];

        if (! $prev) {
            return $this->response(
                $question,
                "Only one regular run found ({$run->period})",
                'Need at least one earlier approved/paid regular run to compute a month-on-month variance.',
                [
                    ['label' => 'Current Period', 'value' => $run->period],
                    ['label' => 'Net Pay', 'value' => 'K'.number_format((float) $run->total_net, 2)],
                ],
                [],
                [],
                [['label' => "Open {$run->period} Run", 'url' => route('payroll.show', $run)]]
            );
        }

        $fmtDelta = function (array $d): string {
            if ($d['change'] === null) {
                return '—';
            }
            $sign = $d['change'] >= 0 ? '+' : '-';

            return $sign.'K'.number_format(abs($d['change']), 2).($d['pct'] !== null ? " ({$sign}".abs($d['pct']).'%)' : '');
        };

        return $this->response(
            $question,
            "Payroll Variance: {$prev->period} → {$run->period}",
            $insights['notes'] ? implode(' ', $insights['notes']) : 'No major swings detected between these two payroll runs.',
            [
                ['label' => 'Gross Change', 'value' => $fmtDelta($insights['gross'])],
                ['label' => 'Net Change', 'value' => $fmtDelta($insights['net'])],
                ['label' => 'Joiners / Leavers', 'value' => count($insights['joiners']).' / '.count($insights['leavers'])],
            ],
            ['Metric', $prev->period, $run->period, 'Change'],
            [
                ['Gross Pay', 'K'.number_format((float) $insights['gross']['before'], 2), 'K'.number_format((float) $insights['gross']['now'], 2), $fmtDelta($insights['gross'])],
                ['Net Pay', 'K'.number_format((float) $insights['net']['before'], 2), 'K'.number_format((float) $insights['net']['now'], 2), $fmtDelta($insights['net'])],
                ['Overtime', 'K'.number_format((float) $insights['overtime']['before'], 2), 'K'.number_format((float) $insights['overtime']['now'], 2), $fmtDelta($insights['overtime'])],
            ],
            [
                ['label' => "Open {$run->period}", 'url' => route('payroll.show', $run)],
                ['label' => "Open {$prev->period}", 'url' => route('payroll.show', $prev)],
            ]
        );
    }

    private function statutorySummary(string $question): array
    {
        $run = PayrollRun::query()->where('sequence', 0)->orderByDesc('period')->orderByDesc('id')->first();
        $company = Tenant::company();
        $nextDeadlines = [];

        if ($company) {
            try {
                $calendar = app(ComplianceService::class)->forCompany($company);
                $nextDeadlines = collect($calendar['items'] ?? $calendar ?? [])->take(3)->all();
            } catch (\Throwable) {
                $nextDeadlines = [];
            }
        }

        if (! $run) {
            return $this->response(
                $question,
                'Statutory Liabilities',
                'Create your first payroll run to automatically calculate PAYE, NAPSA, NHIMA, SDL, and WCFCB totals.',
                [],
                [],
                [],
                [['label' => 'Statutory Returns', 'url' => route('compliance.index')]]
            );
        }

        $paye = (float) $run->total_paye;
        $napsa = (float) $run->total_napsa_employee + (float) $run->total_napsa_employer;
        $nhima = (float) $run->total_nhima_employee + (float) $run->total_nhima_employer;
        $sdl = (float) $run->total_sdl;
        $wcfcb = (float) $run->total_wcfcb;
        $total = $paye + $napsa + $nhima + $sdl + $wcfcb;

        $dueDate = Carbon::createFromFormat('Y-m', substr((string) $run->period, 0, 7))
            ?->addMonth()
            ->day(10)
            ->format('d M Y') ?? '10th of next month';

        return $this->response(
            $question,
            "Statutory Liabilities for {$run->period}",
            "Total statutory remittances for {$run->period} come to K".number_format($total, 2).". Standard ZRA PAYE / NAPSA / NHIMA returns are typically due by {$dueDate}.",
            [
                ['label' => 'Total Due', 'value' => 'K'.number_format($total, 2)],
                ['label' => 'PAYE (ZRA)', 'value' => 'K'.number_format($paye, 2)],
                ['label' => 'NAPSA (10%)', 'value' => 'K'.number_format($napsa, 2)],
                ['label' => 'NHIMA (2%)', 'value' => 'K'.number_format($nhima, 2)],
            ],
            ['Authority / Contribution', 'Employee', 'Employer', 'Total'],
            [
                ['ZRA PAYE', 'K'.number_format($paye, 2), 'K0.00', 'K'.number_format($paye, 2)],
                ['NAPSA', 'K'.number_format((float) $run->total_napsa_employee, 2), 'K'.number_format((float) $run->total_napsa_employer, 2), 'K'.number_format($napsa, 2)],
                ['NHIMA', 'K'.number_format((float) $run->total_nhima_employee, 2), 'K'.number_format((float) $run->total_nhima_employer, 2), 'K'.number_format($nhima, 2)],
                ['SDL', 'K0.00', 'K'.number_format($sdl, 2), 'K'.number_format($sdl, 2)],
                ['WCFCB', 'K0.00', 'K'.number_format($wcfcb, 2), 'K'.number_format($wcfcb, 2)],
            ],
            [
                ['label' => 'Open Statutory Returns', 'url' => route('compliance.index')],
                ['label' => "Export {$run->period} Returns", 'url' => route('payroll.show', $run)],
            ]
        );
    }

    private function missingDataReport(string $question): array
    {
        $employees = Employee::query()->where('status', 'active')->orderBy('first_name')->get();
        $rows = [];

        foreach ($employees as $e) {
            $missing = [];
            if (blank($e->nrc_number)) {
                $missing[] = 'NRC';
            }
            if (blank($e->tpin)) {
                $missing[] = 'TPIN';
            }
            if (! $e->napsa_exempt && blank($e->napsa_ssn)) {
                $missing[] = 'NAPSA SSN';
            }
            if (($e->payment_method ?? 'bank') !== 'cash' && blank($e->bank_account_no)) {
                $missing[] = 'Account / MoMo No.';
            }

            if ($missing) {
                $rows[] = [$e->full_name, $e->staff_no ?? '—', implode(', ', $missing)];
            }
        }

        return $this->response(
            $question,
            $rows ? count($rows).' '.Str::plural('employee has', count($rows)).' missing details' : 'All employee records are complete!',
            $rows
                ? 'Fill in these NRC, TPIN, NAPSA SSN, or payout fields so statutory exports and bank files generate without errors.'
                : 'Every active employee has NRC, TPIN, NAPSA SSN (or valid exemption), and payout details.',
            [
                ['label' => 'Active Staff', 'value' => (string) $employees->count()],
                ['label' => 'Incomplete', 'value' => (string) count($rows)],
            ],
            ['Employee', 'Staff No.', 'Missing Fields'],
            array_slice($rows, 0, 15),
            [
                ['label' => 'Manage Employees', 'url' => route('employees.index')],
                ['label' => 'Send Self-Onboarding Link', 'url' => route('employees.self-onboarding.index')],
            ]
        );
    }

    private function loanSummary(string $question): array
    {
        $loans = EmployeeLoan::query()
            ->with('employee')
            ->whereIn('status', ['active', 'pending'])
            ->orderByDesc('balance')
            ->get();

        $active = $loans->where('status', 'active');
        $pending = $loans->where('status', 'pending');

        return $this->response(
            $question,
            'Staff Loans & Advances Overview',
            $active->count().' active '.Str::plural('loan', $active->count()).' totaling K'.number_format((float) $active->sum('balance'), 2).' outstanding, plus '.$pending->count().' awaiting approval.',
            [
                ['label' => 'Active Loans', 'value' => (string) $active->count()],
                ['label' => 'Total Outstanding', 'value' => 'K'.number_format((float) $active->sum('balance'), 2)],
                ['label' => 'Awaiting Approval', 'value' => (string) $pending->count()],
            ],
            ['Employee', 'Type', 'Status', 'Balance'],
            $loans->take(12)->map(fn (EmployeeLoan $l) => [
                $l->employee?->full_name ?? '—',
                $l->typeLabel(),
                $l->statusLabel(),
                'K'.number_format((float) $l->balance, 2),
            ])->all(),
            [
                ['label' => 'Open Loans & Advances', 'url' => route('loans.index')],
            ]
        );
    }

    private function leaveSummary(string $question): array
    {
        $pending = LeaveRequest::query()->with('employee')->where('status', 'pending')->orderBy('start_date')->get();
        $today = Carbon::today()->toDateString();
        $onLeaveToday = LeaveRequest::query()
            ->with('employee')
            ->where('status', 'approved')
            ->whereDate('start_date', '<=', $today)
            ->whereDate('end_date', '>=', $today)
            ->get();

        return $this->response(
            $question,
            'Leave Snapshot',
            "{$onLeaveToday->count()} ".Str::plural('employee is', $onLeaveToday->count())." on approved leave today, and {$pending->count()} ".Str::plural('request is', $pending->count()).' waiting for review.',
            [
                ['label' => 'On Leave Today', 'value' => (string) $onLeaveToday->count()],
                ['label' => 'Pending Requests', 'value' => (string) $pending->count()],
            ],
            ['Employee', 'Type', 'Dates', 'Days', 'Status'],
            $pending->concat($onLeaveToday)->unique('id')->take(12)->map(fn (LeaveRequest $l) => [
                $l->employee?->full_name ?? '—',
                Str::headline($l->leave_type),
                Carbon::parse($l->start_date)->format('d M').' – '.Carbon::parse($l->end_date)->format('d M'),
                (string) $l->days,
                Str::headline($l->status),
            ])->all(),
            [
                ['label' => 'Manage Leave', 'url' => route('leave.index')],
            ]
        );
    }

    private function approvalsSummary(string $question, ?User $user): array
    {
        $waitingOnUser = $user ? (int) rescue(fn () => app(ApprovalService::class)->waitingOn($user)->count(), 0, false) : 0;
        $pendingLeave = LeaveRequest::query()->where('status', 'pending')->count();
        $pendingLoans = EmployeeLoan::query()->where('status', 'pending')->count();
        $pendingBanks = BankDetailChange::query()->where('status', 'pending')->count();
        $openAlerts = AnomalyFlag::query()->whereNull('resolved_at')->count();

        return $this->response(
            $question,
            'Pending Approvals & Alerts',
            "You have {$waitingOnUser} ".Str::plural('item', $waitingOnUser)." waiting directly on you, and {$openAlerts} unresolved payroll ".Str::plural('alert', $openAlerts).'.',
            [
                ['label' => 'Waiting on You', 'value' => (string) $waitingOnUser],
                ['label' => 'Pending Leave', 'value' => (string) $pendingLeave],
                ['label' => 'Pending Loans', 'value' => (string) $pendingLoans],
                ['label' => 'Bank Changes', 'value' => (string) $pendingBanks],
            ],
            ['Queue', 'Count'],
            [
                ['Leave requests', (string) $pendingLeave],
                ['Loans & advances', (string) $pendingLoans],
                ['Bank detail changes', (string) $pendingBanks],
                ['Open payroll anomalies', (string) $openAlerts],
            ],
            [
                ['label' => 'Open Approvals Inbox', 'url' => route('approvals.index')],
                ['label' => 'Bank Changes', 'url' => route('bank-changes.index')],
            ]
        );
    }

    private function headcountSummary(string $question): array
    {
        $employees = Employee::query()->where('status', 'active')->with('activeContract')->get();
        $byDept = $employees
            ->groupBy(fn (Employee $e) => filled($e->department) ? $e->department : 'Unassigned')
            ->map(fn ($group, $dept) => [
                $dept,
                (string) $group->count(),
                'K'.number_format((float) $group->sum(fn (Employee $e) => (float) ($e->activeContract?->basic_salary ?? 0)), 2),
            ])
            ->sortByDesc(fn ($row) => (int) $row[1])
            ->values()
            ->all();

        $totalBasic = (float) $employees->sum(fn (Employee $e) => (float) ($e->activeContract?->basic_salary ?? 0));

        return $this->response(
            $question,
            "Headcount & Monthly Basic Pay ({$employees->count()} active)",
            "Your active workforce spans ".count($byDept).' '.Str::plural('department', count($byDept)).' with a combined monthly basic salary of K'.number_format($totalBasic, 2).'.',
            [
                ['label' => 'Active Staff', 'value' => (string) $employees->count()],
                ['label' => 'Departments', 'value' => (string) count($byDept)],
                ['label' => 'Monthly Basic', 'value' => 'K'.number_format($totalBasic, 2)],
            ],
            ['Department', 'Staff', 'Total Basic (ZMW)'],
            $byDept,
            [
                ['label' => 'View Employees', 'url' => route('employees.index')],
                ['label' => 'Gross-Up Calculator', 'url' => route('payroll.gross-up.index')],
            ]
        );
    }

    private function findEmployeeFromQuestion(string $q): ?Employee
    {
        $employees = Employee::query()->where('status', 'active')->with('activeContract')->get();

        foreach ($employees as $e) {
            $full = Str::lower(trim($e->full_name));
            $first = Str::lower(trim((string) $e->first_name));
            $last = Str::lower(trim((string) $e->last_name));
            $staffNo = Str::lower(trim((string) $e->staff_no));

            if (($full !== '' && Str::contains($q, $full))
                || ($staffNo !== '' && Str::contains($q, $staffNo))
                || (strlen($last) >= 3 && Str::contains($q, $last))
                || (strlen($first) >= 4 && Str::contains($q, $first))) {
                return $e;
            }
        }

        return null;
    }

    private function employeeSnapshot(string $question, Employee $e): array
    {
        $basic = (float) ($e->activeContract?->basic_salary ?? 0);
        $loanBal = (float) EmployeeLoan::query()
            ->where('employee_id', $e->id)
            ->whereIn('status', ['active', 'approved'])
            ->sum('balance');

        return $this->response(
            $question,
            "{$e->full_name} ({$e->staff_no})",
            ($e->job_title ?: 'Employee').' in '.($e->department ?: 'Unassigned').'. Basic salary is K'.number_format($basic, 2).' with '.number_format((float) $e->annual_leave_balance, 1).' annual leave days remaining.',
            [
                ['label' => 'Basic Salary', 'value' => 'K'.number_format($basic, 2)],
                ['label' => 'Leave Balance', 'value' => number_format((float) $e->annual_leave_balance, 1).' days'],
                ['label' => 'Active Loan', 'value' => 'K'.number_format($loanBal, 2)],
            ],
            ['Field', 'Value'],
            [
                ['Contract Type', Str::headline($e->activeContract?->contract_type ?? 'permanent')],
                ['NRC / TPIN', ($e->nrc_number ?: 'Missing').' / '.($e->tpin ?: 'Missing')],
                ['NAPSA SSN', $e->napsa_exempt ? 'Exempt' : ($e->napsa_ssn ?: 'Missing')],
                ['Payout Method', Str::headline($e->payment_method ?? 'bank').($e->bank_name ? " ({$e->bank_name})" : '')],
            ],
            [
                ['label' => 'Edit Employee', 'url' => route('employees.edit', $e)],
                ['label' => 'Exit & Gratuity Calculator', 'url' => route('employees.exit-settlement.index')],
            ]
        );
    }

    /** @param array<int, string> $keywords */
    private function matches(string $haystack, array $keywords): bool
    {
        foreach ($keywords as $kw) {
            if (Str::contains($haystack, $kw)) {
                return true;
            }
        }

        return false;
    }

    /** @return array<string, mixed> */
    private function response(
        string $question,
        string $title,
        string $summary,
        array $metrics,
        array $columns,
        array $rows,
        array $actions
    ): array {
        return [
            'question' => $question,
            'title' => $title,
            'summary' => $summary,
            'metrics' => $metrics,
            'columns' => $columns,
            'rows' => $rows,
            'actions' => $actions,
            'suggestions' => $this->quickPrompts(),
        ];
    }
}
