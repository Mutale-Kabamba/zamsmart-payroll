<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Support\Totp;
use chillerlan\QRCode\Output\QRMarkupSVG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Account → Two-factor sign-in: set up an authenticator app, recovery codes, turn it off. */
class TwoFactorController extends Controller
{
    private const PENDING_SECRET = 'two_factor_pending_secret';

    public function show(Request $request): View
    {
        $user = $request->user();
        $secret = null;
        $qr = null;

        if (! $user->hasTwoFactor()) {
            $secret = $request->session()->get(self::PENDING_SECRET) ?: Totp::generateSecret();
            $request->session()->put(self::PENDING_SECRET, $secret);
            $uri = Totp::provisioningUri($secret, $user->email, (string) config('security.two_factor.issuer'));
            $qr = (new QRCode(new QROptions([
                'outputInterface' => QRMarkupSVG::class,
                'outputBase64' => true,
                'quietzoneSize' => 2,
            ])))->render($uri);
        }

        return view('account.two-factor', [
            'user' => $user,
            'secret' => $secret ? trim(chunk_split($secret, 4, ' ')) : null,
            'qr' => $qr,
            'recoveryCodes' => session('recovery_codes'),
            'required' => $user->requiresTwoFactor(),
            'layout' => $this->layoutFor($user),
        ]);
    }

    public function confirm(Request $request): RedirectResponse
    {
        $user = $request->user();
        $secret = $request->session()->get(self::PENDING_SECRET);
        $data = $request->validate(['code' => ['required', 'string', 'max:10']]);

        if ($user->hasTwoFactor()) {
            return redirect()->route('two-factor.show');
        }

        $step = $secret ? Totp::verify($secret, $data['code']) : null;
        if (! $step) {
            throw ValidationException::withMessages(['code' => 'That code is not right. Scan the QR code again and enter the 6 digits your app shows now.']);
        }

        $user->forceFill([
            'two_factor_secret' => $secret,
            'two_factor_confirmed_at' => now(),
            'two_factor_last_step' => $step,
        ])->save();
        $codes = $user->regenerateRecoveryCodes();
        $request->session()->forget(self::PENDING_SECRET);

        $this->log($user, 'Turned on two-factor sign-in');

        return redirect()->route('two-factor.show')
            ->with('recovery_codes', $codes)
            ->with('success', 'Two-factor sign-in is on. Save your recovery codes somewhere safe.');
    }

    public function regenerate(Request $request): RedirectResponse
    {
        $user = $request->user();
        $this->checkPassword($request);
        abort_unless($user->hasTwoFactor(), 404);

        $codes = $user->regenerateRecoveryCodes();
        $this->log($user, 'Made new two-factor recovery codes');

        return redirect()->route('two-factor.show')->with('recovery_codes', $codes)->with('success', 'New recovery codes made. The old ones no longer work.');
    }

    public function disable(Request $request): RedirectResponse
    {
        $user = $request->user();
        $this->checkPassword($request);

        if ($user->requiresTwoFactor()) {
            return back()->withErrors(['current_password' => 'Two-factor sign-in is required for your role and can\'t be turned off.']);
        }

        $user->disableTwoFactor();
        $this->log($user, 'Turned off two-factor sign-in');

        return redirect()->route('two-factor.show')->with('success', 'Two-factor sign-in is off.');
    }

    private function checkPassword(Request $request): void
    {
        $request->validate(['current_password' => ['required', 'string']]);

        if (! Hash::check($request->input('current_password'), $request->user()->password)) {
            throw ValidationException::withMessages(['current_password' => 'That password is not right.']);
        }
    }

    private function log($user, string $what): void
    {
        Log::info($what, ['user_id' => $user->id]);
        ActivityLog::record('security', $what);
    }

    private function layoutFor($user): string
    {
        return match (true) {
            $user->isSuperAdmin() => 'layouts.platform',
            default => 'layouts.app',
        };
    }
}
