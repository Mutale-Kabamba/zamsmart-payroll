<?php

namespace App\Http\Controllers;

use App\Services\EmployerOnboardingService;
use App\Support\EmployerRules;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/** Public employer sign-up. New employers wait for Super Admin verification. */
class RegistrationController extends Controller
{
    public function create(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect(Auth::user()->homeRoute());
        }

        return view('auth.register');
    }

    public function store(Request $request, EmployerOnboardingService $onboarding): RedirectResponse
    {
        $data = $request->validate(
            EmployerRules::company() + EmployerRules::admin() + EmployerRules::documents() + [
                'accept_terms' => ['accepted'],
            ],
            ['accept_terms.accepted' => 'Please accept the Terms of Service and Privacy Policy.'],
            EmployerRules::attributes(),
        );

        $user = $onboarding->register($data['company'], $data['admin'], $request->file('documents', []));

        Auth::login($user);
        $request->session()->regenerate();

        if ($user->needsEmailVerification()) {
            return redirect()->route('verification.notice')
                ->with('success', "Application saved. Confirm your email address to send it to ZamSmart for verification.");
        }

        return redirect()->route('account.status')->with('success', 'Application submitted. We\'ll email you once your company is verified.');
    }
}
