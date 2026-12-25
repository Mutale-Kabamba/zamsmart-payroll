<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\EmployerOnboardingService;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

/** Email ownership check: "check your inbox" page, the emailed link, resend and fix-a-typo. */
class EmailVerificationController extends Controller
{
    public function notice(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        if ($user->must_change_password || ! $user->needsEmailVerification()) {
            return redirect($user->homeRoute());
        }

        return view('auth.verify-email', ['user' => $user]);
    }

    /** The link from VerifyEmailMail. Works without being signed in: the signature proves it came from us. */
    public function verify(Request $request, int $id, string $hash, EmployerOnboardingService $onboarding): RedirectResponse
    {
        $user = $request->user()?->getKey() === $id ? $request->user() : User::find($id);

        if (! $user || ! $request->hasValidSignature() || ! hash_equals(sha1($user->getEmailForVerification()), $hash)) {
            return redirect()->route($request->user() ? 'verification.notice' : 'login')->withErrors([
                'link' => 'This confirmation link is invalid or has expired. Sign in to get a new one.',
            ]);
        }

        $justVerified = ! $user->hasVerifiedEmail();

        if ($justVerified) {
            $user->markEmailAsVerified();
            event(new Verified($user));
            $onboarding->emailVerified($user);
        }

        // A new employer applicant is signed straight in to wait for approval. Only the first
        // click does this, so an old link can't be reused as a way to sign in.
        if ($justVerified && ! $request->user()?->is($user) && $this->signsInOnConfirm($user)) {
            if ($request->user()) {
                Auth::logout();
                $request->session()->invalidate();
            }

            Auth::login($user);
            $request->session()->regenerate();

            return redirect($user->homeRoute())->with('success', 'Thanks — your email address is confirmed. We\'ll email you as soon as your account is approved.');
        }

        if ($request->user()?->is($user)) {
            return redirect($user->homeRoute())->with('success', 'Thanks — your email address is confirmed.');
        }

        return redirect()->route('login')->with('success', 'Your email address is confirmed. Sign in to continue.');
    }

    /** Only an employer who just signed up (admin of a pending company, not deactivated). */
    private function signsInOnConfirm(User $user): bool
    {
        return $user->isAdmin()
            && $user->deactivated_at === null
            && ! $user->must_change_password
            && (bool) $user->company?->isPending();
    }

    public function resend(Request $request): RedirectResponse
    {
        $user = $request->user();

        if (! $user->needsEmailVerification()) {
            return redirect($user->homeRoute());
        }

        return $this->sendLink($user, "We've sent a new confirmation link to {$user->email}.");
    }

    /** Lets someone who mistyped their address at sign-up correct it before confirming. */
    public function changeEmail(Request $request): RedirectResponse
    {
        $user = $request->user();

        if (! $user->needsEmailVerification()) {
            return redirect($user->homeRoute());
        }

        $email = $request->validate([
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
        ])['email'];

        $user->forceFill(['email' => $email, 'email_verified_at' => null])->save();
        $user->employee?->update(['email' => $email]);

        return $this->sendLink($user, "Email address updated. We've sent a confirmation link to {$email}.");
    }

    private function sendLink(User $user, string $message): RedirectResponse
    {
        try {
            $user->sendEmailVerificationNotification();
        } catch (Throwable $e) {
            Log::warning('Verification email failed', ['user_id' => $user->id, 'error' => $e->getMessage()]);

            return back()->withErrors(['link' => 'We couldn\'t send the email just now. Please try again in a few minutes.']);
        }

        return back()->with('success', $message);
    }
}
