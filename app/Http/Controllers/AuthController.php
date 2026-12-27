<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect(Auth::user()->homeRoute());
        }

        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        // 5 wrong passwords a minute per account+IP, and 20 a minute per IP across accounts.
        $accountKey = 'login:'.Str::lower($credentials['email']).'|'.$request->ip();
        $ipKey = 'login-ip:'.$request->ip();
        foreach ([[$accountKey, 5], [$ipKey, 20]] as [$key, $max]) {
            if (RateLimiter::tooManyAttempts($key, $max)) {
                Log::warning('Login locked out after repeated failures', ['email' => $credentials['email'], 'ip' => $request->ip()]);

                throw ValidationException::withMessages([
                    'email' => 'Too many sign-in attempts. Please try again in '.RateLimiter::availableIn($key).' seconds.',
                ]);
            }
        }

        $active = fn ($query) => $query->whereNull('deactivated_at');

        if (Auth::validate([...$credentials, $active])) {
            RateLimiter::clear($accountKey);
            $user = Auth::getProvider()->retrieveByCredentials([...$credentials, $active]);

            // Password is right: an authenticator code is still needed before the session is signed in.
            if ($user->hasTwoFactor()) {
                $request->session()->regenerate();
                $request->session()->put(TwoFactorChallengeController::SESSION_KEY, [
                    'id' => $user->id,
                    'remember' => $request->boolean('remember'),
                    'expires' => now()->addMinutes((int) config('security.two_factor.challenge_minutes', 5))->timestamp,
                ]);

                return redirect()->route('two-factor.challenge');
            }

            Auth::login($user, $request->boolean('remember'));
            $request->session()->regenerate();

            return redirect()->intended(Auth::user()->homeRoute());
        }

        RateLimiter::hit($accountKey, 60);
        RateLimiter::hit($ipKey, 60);

        return back()->withErrors([
            'email' => 'Invalid email or password.',
        ])->onlyInput('email');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
