<?php

namespace App\Http\Controllers;

use App\Services\WhatsApp\WhatsAppOtpService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PhoneVerificationController extends Controller
{
    public function sendOtp(Request $request, WhatsAppOtpService $otp): JsonResponse|RedirectResponse
    {
        $data = $request->validate([
            'phone' => ['required', 'string', 'min:9', 'max:25'],
        ]);

        $res = $otp->sendOtp($request->user(), $data['phone']);

        if ($request->expectsJson()) {
            return response()->json($res, $res['ok'] ? 200 : 422);
        }

        return $res['ok']
            ? back()->with('success', 'Verification code sent to your WhatsApp.')
            : back()->withErrors(['phone' => $res['error'] ?? 'Could not send OTP.']);
    }

    public function verifyOtp(Request $request, WhatsAppOtpService $otp): JsonResponse|RedirectResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'digits:6'],
        ]);

        $res = $otp->verifyOtp($request->user(), $data['code']);

        if ($request->expectsJson()) {
            return response()->json($res, $res['ok'] ? 200 : 422);
        }

        return $res['ok']
            ? back()->with('success', 'Phone number verified via WhatsApp.')
            : back()->withErrors(['code' => $res['error'] ?? 'Invalid code.']);
    }
}
