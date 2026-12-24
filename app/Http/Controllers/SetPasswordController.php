<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\View\View;

/** Lets an invited employer admin choose their password (link from EmployerInvitedMail). */
class SetPasswordController extends Controller
{
    public function create(Request $request, string $token): View
    {
        return view('auth.set-password', [
            'token' => $token,
            'email' => (string) $request->query('email'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', PasswordRule::min(8)->letters()->numbers()],
        ]);

        $status = Password::broker('invites')->reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) {
                $user->forceFill([
                    'password' => $password,
                    'remember_token' => Str::random(60),
                    // The link was emailed to this address, so opening it confirms ownership.
                    'email_verified_at' => $user->email_verified_at ?? now(),
                ])->save();

                Auth::login($user);
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            return back()->withInput($request->only('email'))->withErrors([
                'email' => 'This link is invalid or has expired. Ask ZamSmart to send a new invitation.',
            ]);
        }

        $request->session()->regenerate();

        return redirect(Auth::user()->homeRoute())->with('success', 'Your password is set. Welcome to ZamSmart Payroll!');
    }
}
