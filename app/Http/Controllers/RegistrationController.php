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
    public function create(Request $request): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect(Auth::user()->homeRoute());
        }

        $refCode = strtoupper(trim((string) $request->query('ref', '')));

        return view('auth.register', compact('refCode'));
    }

    public function store(Request $request, EmployerOnboardingService $onboarding): RedirectResponse
    {
        $data = $request->validate(
            EmployerRules::company() + EmployerRules::admin() + EmployerRules::documents() + [
                'accept_terms' => ['accepted'],
                'referral_code' => ['nullable', 'string', 'max:40'],
            ],
            ['accept_terms.accepted' => 'Please accept the Terms of Service and Privacy Policy.'],
            EmployerRules::attributes(),
        );

        $user = $onboarding->register($data['company'], $data['admin'], $request->file('documents', []));

        // Apply promo / referral partner code if valid
        $rawCode = strtoupper(trim((string) ($data['referral_code'] ?? $request->query('ref', ''))));
        if ($rawCode !== '') {
            $promo = \App\Models\PromoCode::query()
                ->where('code', $rawCode)
                ->where('is_active', true)
                ->first();

            if ($promo && ! $promo->isExpired() && ! $promo->isExhausted()) {
                $promo->increment('redemptions');
                $user->company?->update(['referral_code' => $promo->code]);
            }
        }

        // Non-blocking Super Admin WhatsApp alert on new employer signup
        app(\App\Services\WhatsApp\WhatsAppNotificationService::class)->notifySuperAdmin(
            'New employer registered: '.($data['company']['name'] ?? 'Company').($rawCode ? " (Ref: {$rawCode})" : '').'. Open Platform → Employers to review.'
        );

        Auth::login($user);
        $request->session()->regenerate();

        if ($user->needsEmailVerification()) {
            return redirect()->route('verification.notice')
                ->with('success', "Application saved. Confirm your email address to send it to ZamSmart for verification.");
        }

        return redirect()->route('account.status')->with('success', 'Application submitted. We\'ll email you once your company is verified.');
    }
}
