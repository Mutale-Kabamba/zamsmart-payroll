<?php

namespace App\Http\Controllers;

use App\Support\Tenant;
use App\Models\AnomalyFlag;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\PayrollRun;
use App\Models\StatutoryRuleVersion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View|RedirectResponse
    {
        if (! Auth::user()->isEmployerStaff()) {
            return redirect()->route('portal.index');
        }

        $company = Tenant::company();
        $activeEmployees = Employee::where('status', 'active')->with('activeContract')->get();
        $latestRun = PayrollRun::with('anomalyFlags')->orderByDesc('period')->first();
        $recentRuns = PayrollRun::orderByDesc('period')->take(5)->get();
        $pendingLeaves = LeaveRequest::where('status', 'pending')->with('employee')->latest()->get();
        $openAnomalies = $latestRun
            ? AnomalyFlag::where('payroll_run_id', $latestRun->id)->whereNull('resolved_at')->count()
            : 0;
        $activeRules = StatutoryRuleVersion::activeForDate(now()->toDateString());

        $estimatedMonthlyBasic = $activeEmployees->sum(fn ($e) => (float) ($e->activeContract?->basic_salary ?? 0));

        $todos = $this->todos();

        return view('admin.dashboard', compact(
            'todos',
            'company',
            'activeEmployees',
            'latestRun',
            'recentRuns',
            'pendingLeaves',
            'openAnomalies',
            'activeRules',
            'estimatedMonthlyBasic',
        ));
    }

    /** @return array<int, array{label: string, url: string, tone: string}> things waiting on the employer */
    private function todos(): array
    {
        $todos = [];
        $add = function (int $count, string $one, string $many, string $url, string $tone = 'amber') use (&$todos) {
            if ($count > 0) {
                $todos[] = ['label' => $count.' '.($count === 1 ? $one : $many), 'url' => $url, 'tone' => $tone];
            }
        };

        // Only what is waiting for THIS person in the employer's approval chains.
        $mine = rescue(fn () => app(\App\Services\ApprovalService::class)->waitingOn(auth()->user())->countBy('type'), collect(), false);
        $add((int) $mine->get('leave', 0), 'leave request to decide', 'leave requests to decide', route('leave.index', ['status' => 'pending']));
        $add((int) $mine->get('loan', 0), 'loan or advance to approve', 'loans or advances to approve', route('loans.index'));
        $add((int) $mine->get('bank_change', 0), 'payment details change to approve', 'payment details changes to approve', route('bank-changes.index'));
        $add((int) $mine->get('payroll_run', 0), 'payroll run to approve', 'payroll runs to approve', route('approvals.index'));
        $add((int) $mine->get('contractor_payment', 0), 'contractor payment to approve', 'contractor payments to approve', route('approvals.index'));

        $contracts = \App\Models\ContractDocument::query();
        $add((clone $contracts)->where('status', 'declined')->where('updated_at', '>=', now()->subDays(30))->count(),
            'contract an employee asked to change', 'contracts employees asked to change', route('employees.index'), 'rose');
        $overdue = (clone $contracts)->where('status', 'accepted')->whereNull('commissioner_notified_at')->whereNotNull('commissioner_notice_due')->get();
        foreach ($overdue->sortBy('commissioner_notice_due') as $doc) {
            $late = $doc->commissioner_notice_due->isPast();
            $todos[] = [
                'label' => "Tell the Labour Commissioner about {$doc->get('employee.full_name')}'s contract ".($late ? '(overdue since ' : 'by ').$doc->commissioner_notice_due->format('d M').($late ? ')' : ''),
                'url' => route('contracts.edit', $doc),
                'tone' => $late ? 'rose' : 'amber',
            ];
        }
        foreach (app(\App\Services\ComplianceService::class)->needingAttention() as $row) {
            $todos[] = [
                'label' => "{$row['label']} for {$row['period_label']}: K".number_format($row['amount'], 2).($row['status'] === 'overdue' ? ' — overdue since ' : ' — due ').$row['due']->format('d M'),
                'url' => route('compliance.index'),
                'tone' => $row['status'] === 'overdue' ? 'rose' : 'amber',
            ];
        }
        $add((clone $contracts)->where('status', 'sent')->where('sent_at', '<=', now()->subDays(7))->count(),
            'contract unsigned for over a week', 'contracts unsigned for over a week', route('employees.index'), 'slate');

        return $todos;
    }
}
