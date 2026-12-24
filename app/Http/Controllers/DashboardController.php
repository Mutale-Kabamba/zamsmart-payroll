<?php

namespace App\Http\Controllers;

use App\Models\AnomalyFlag;
use App\Models\CompanyProfile;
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
        if (! Auth::user()->isAdmin()) {
            return redirect()->route('portal.index');
        }

        $company = CompanyProfile::current();
        $activeEmployees = Employee::where('status', 'active')->with('activeContract')->get();
        $latestRun = PayrollRun::with('anomalyFlags')->orderByDesc('period')->first();
        $recentRuns = PayrollRun::orderByDesc('period')->take(5)->get();
        $pendingLeaves = LeaveRequest::where('status', 'pending')->with('employee')->latest()->get();
        $openAnomalies = $latestRun
            ? AnomalyFlag::where('payroll_run_id', $latestRun->id)->whereNull('resolved_at')->count()
            : 0;
        $activeRules = StatutoryRuleVersion::activeForDate(now()->toDateString());

        $estimatedMonthlyBasic = $activeEmployees->sum(fn ($e) => (float) ($e->activeContract?->basic_salary ?? 0));

        return view('admin.dashboard', compact(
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
}
