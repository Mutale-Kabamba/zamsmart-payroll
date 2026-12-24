<?php

namespace App\Http\Controllers;

use App\Services\EmployerOnboardingService;
use App\Support\EmployerRules;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

/** Status page for employers that are pending, rejected or suspended. */
class AccountStatusController extends Controller
{
    public function show(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        if ($user->isSuperAdmin()) {
            return redirect()->route('platform.employers.index');
        }

        $company = $user->company;

        if ($company?->isApproved()) {
            return redirect($user->homeRoute());
        }

        return view('account.status', [
            'company' => $company,
            'canResubmit' => $user->isAdmin() && $company?->isRejected(),
            'documents' => $user->isAdmin() ? $company?->verificationDocuments()->latest()->get() : collect(),
        ]);
    }

    public function resubmit(Request $request, EmployerOnboardingService $onboarding): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->isAdmin() && $user->company?->isRejected(), 403);

        $data = $request->validate(
            EmployerRules::company() + EmployerRules::documents(required: false),
            [],
            EmployerRules::attributes(),
        );

        try {
            $onboarding->resubmit($user->company, $data['company'], $request->file('documents', []));
        } catch (RuntimeException $e) {
            return back()->withErrors(['status' => $e->getMessage()]);
        }

        return redirect()->route('account.status')->with('success', 'Thanks — your application has been sent for verification again.');
    }
}
