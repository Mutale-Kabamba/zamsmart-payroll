<?php

namespace App\Http\Controllers;

use App\Models\CompanyProfile;
use App\Support\CompanyBrand;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(Request $request): View|RedirectResponse|Response
    {
        if (Auth::check()) {
            return redirect(Auth::user()->homeRoute());
        }

        // Explicit opt-out clears the remembered branded login cookie.
        if ($request->boolean('standard')) {
            return response(view('auth.login'))->withCookie(cookie()->forget(CompanyBrand::BRAND_COOKIE));
        }

        // Direct query shortcut: /login?company=slug -> /login/slug
        if ($request->filled('company')) {
            $slug = strtolower(trim((string) $request->query('company')));
            $company = CompanyProfile::where('brand_slug', $slug)->first();
            if ($company && ($resolvedSlug = CompanyBrand::loginSlug($company))) {
                return redirect()->route('login.branded', $resolvedSlug);
            }
        }

        // Auto-route returning browsers straight to their company's branded login page.
        if ($cookieSlug = strtolower(trim((string) $request->cookie(CompanyBrand::BRAND_COOKIE, '')))) {
            $company = CompanyProfile::where('brand_slug', $cookieSlug)->first();
            if ($company && ($resolvedSlug = CompanyBrand::loginSlug($company))) {
                return redirect()->route('login.branded', $resolvedSlug);
            }

            return response(view('auth.login'))->withCookie(cookie()->forget(CompanyBrand::BRAND_COOKIE));
        }

        return view('auth.login');
    }

    public function login(Request $request, ?string $slug = null): RedirectResponse
    {
        $targetCompany = null;
        if ($slug !== null) {
            $targetCompany = CompanyProfile::where('brand_slug', strtolower(trim($slug)))->firstOrFail();
            abort_unless(CompanyBrand::isAllowed($targetCompany), 404);
        }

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

            // Restrict custom branded login strictly to members of that company (plus Super Admin).
            if ($targetCompany && ! $user->isSuperAdmin()) {
                $belongs = (int) $user->company_profile_id === (int) $targetCompany->id
                    || $user->memberships()
                        ->where('company_profile_id', $targetCompany->id)
                        ->whereNull('deactivated_at')
                        ->exists();

                if (! $belongs) {
                    RateLimiter::hit($accountKey, 60);

                    return back()->withErrors([
                        'email' => 'You do not have access to this company portal.',
                    ])->onlyInput('email');
                }

                // Multi-company members logging in on a specific company portal switch into it immediately.
                if ((int) $user->company_profile_id !== (int) $targetCompany->id) {
                    $user->switchCompany($targetCompany);
                }
            }

            $brandSlug = $targetCompany
                ? CompanyBrand::loginSlug($targetCompany)
                : ($user->isSuperAdmin() ? null : CompanyBrand::loginSlug($user->company));

            // Password is right: an authenticator code is still needed before the session is signed in.
            if ($user->hasTwoFactor()) {
                $request->session()->regenerate();
                $request->session()->put(TwoFactorChallengeController::SESSION_KEY, [
                    'id' => $user->id,
                    'remember' => $request->boolean('remember'),
                    'expires' => now()->addMinutes((int) config('security.two_factor.challenge_minutes', 5))->timestamp,
                ]);

                $redirect = redirect()->route('two-factor.challenge');

                return $brandSlug ? $redirect->withCookie(self::brandCookie($brandSlug)) : $redirect;
            }

            Auth::login($user, $request->boolean('remember'));
            $request->session()->regenerate();

            $redirect = redirect()->intended(Auth::user()->homeRoute());

            return $brandSlug ? $redirect->withCookie(self::brandCookie($brandSlug)) : $redirect;
        }

        RateLimiter::hit($accountKey, 60);
        RateLimiter::hit($ipKey, 60);

        return back()->withErrors([
            'email' => 'Invalid email or password.',
        ])->onlyInput('email');
    }

    public function logout(Request $request): RedirectResponse
    {
        $user = $request->user();
        $brandSlug = ($user && ! $user->isSuperAdmin())
            ? CompanyBrand::loginSlug($user->company)
            : null;

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($brandSlug) {
            return redirect()->route('login.branded', $brandSlug)
                ->withCookie(self::brandCookie($brandSlug));
        }

        return redirect()->route('home');
    }

    public static function brandCookie(string $slug): \Symfony\Component\HttpFoundation\Cookie
    {
        return cookie(CompanyBrand::BRAND_COOKIE, $slug, 60 * 24 * 60, '/', null, null, true, false, 'lax');
    }
}
