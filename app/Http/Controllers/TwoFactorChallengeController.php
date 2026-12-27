<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\CompanyBrand;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Second step of sign-in: the 6-digit code from the authenticator app, or a recovery code. */
class TwoFactorChallengeController extends Controller
{
    public const SESSION_KEY = 'login_two_factor';

    public function show(Request $request): View|RedirectResponse
    {
        $user = $this->pendingUser($request);
        if (! $user) {
            return redirect()->route('login')->withErrors(['email' => 'Please sign in again.']);
        }

        $company = $user->isSuperAdmin() ? null : $user->company;
        $brand = CompanyBrand::for($company);

        if ($company && $brand['allowed']) {
            return view('auth.branded.two-factor', [
                'company' => $company,
                'brand' => $brand,
                'backUrl' => CompanyBrand::loginUrl($company),
            ]);
        }

        return view('auth.two-factor-challenge');
    }

    public function verify(Request $request): RedirectResponse
    {
        $user = $this->pendingUser($request);
        if (! $user) {
            return redirect()->route('login')->withErrors(['email' => 'That took too long. Please sign in again.']);
        }

        $data = $request->validate(['code' => ['required', 'string', 'max:20']]);
        $key = 'two-factor:'.$user->id;

        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['code' => 'Too many wrong codes. Try again in '.RateLimiter::availableIn($key).' seconds.']);
        }

        if (! $user->verifyTwoFactorCode($data['code'])) {
            RateLimiter::hit($key, 60);
            Log::warning('Wrong two-factor code at sign-in', ['user_id' => $user->id, 'ip' => $request->ip()]);

            throw ValidationException::withMessages(['code' => 'That code is not right. Check your authenticator app and try again.']);
        }

        RateLimiter::clear($key);
        $remember = (bool) $request->session()->get(self::SESSION_KEY.'.remember');
        $request->session()->forget(self::SESSION_KEY);

        Auth::login($user, $remember);
        $request->session()->regenerate();

        $brandSlug = $user->isSuperAdmin() ? null : CompanyBrand::loginSlug($user->company);
        $redirect = redirect()->intended($user->homeRoute());

        return $brandSlug ? $redirect->withCookie(AuthController::brandCookie($brandSlug)) : $redirect;
    }

    private function pendingUser(Request $request): ?User
    {
        $pending = $request->session()->get(self::SESSION_KEY);

        if (! is_array($pending) || ($pending['expires'] ?? 0) < now()->timestamp) {
            $request->session()->forget(self::SESSION_KEY);

            return null;
        }

        return User::whereKey($pending['id'])->whereNull('deactivated_at')->first();
    }
}
