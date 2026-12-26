<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Services\MailTestService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Platform-wide email delivery (SMTP, test email, and template previews).
 * Accessible only by the ZamSmart Super Admin.
 */
class EmailDeliveryController extends Controller
{
    public function index(MailTestService $mail): View
    {
        $mailStatus = $mail->status();

        return view('platform.email', compact('mailStatus'));
    }

    public function sendTest(Request $request, MailTestService $mail): RedirectResponse
    {
        $data = $request->validate([
            'test_email' => ['required', 'email', 'max:150'],
        ]);

        if ($error = $mail->send($data['test_email'])) {
            return back()->withInput()->withErrors(['test_email' => 'Test email failed: '.$error]);
        }

        $note = config('mail.default') === 'log' ? ' (written to the log only — MAIL_MAILER is set to log)' : '';

        return back()->with('success', "Test email sent to {$data['test_email']}{$note}.");
    }
}
