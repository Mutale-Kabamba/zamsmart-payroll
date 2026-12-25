<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\CompanyMembership;
use App\Models\CompanyProfile;
use App\Models\Employee;
use App\Models\PayrollRun;
use App\Services\ComplianceService;
use App\Support\Tenant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Accountants and group owners who serve several employers: overview and switching. */
class CompanySwitchController extends Controller
{
    public function index(Request $request, ComplianceService $compliance): View
    {
        $user = $request->user();
        $memberships = $user->memberships()->whereNull('deactivated_at')->with('company')->get()
            ->filter(fn (CompanyMembership $m) => $m->company !== null)
            ->sortBy(fn (CompanyMembership $m) => $m->company->name)->values();

        // Each summary is computed while acting as that employer, so the tenant scope still applies.
        $companies = $memberships->map(function (CompanyMembership $m) use ($user, $compliance) {
            $company = $m->company;
            $summary = ['membership' => $m, 'company' => $company, 'active' => $company->id === $user->company_profile_id, 'approved' => $company->isApproved()];
            if (! $summary['approved']) {
                return $summary;
            }

            return $summary + Tenant::run($company, function () use ($compliance) {
                $latest = PayrollRun::orderByDesc('period')->orderByDesc('sequence')->first();
                $returns = $compliance->needingAttention();

                return [
                    'employees' => Employee::where('status', 'active')->count(),
                    'latest_run' => $latest,
                    'drafts' => PayrollRun::where('status', 'draft')->count(),
                    'overdue' => $returns->where('status', 'overdue')->count(),
                    'due_soon' => $returns->where('status', 'due_soon')->count(),
                ];
            });
        });

        return view('admin.companies.index', ['companies' => $companies]);
    }

    public function switch(Request $request, CompanyProfile $company): RedirectResponse
    {
        $user = $request->user();
        $from = $user->company?->name;
        $user->switchCompany($company);
        $request->session()->regenerateToken();

        ActivityLog::record('team', "Switched from {$from} to {$company->name}", route('dashboard'));

        return redirect()->route('dashboard')->with('success', "You are now working in {$company->name}.");
    }
}
