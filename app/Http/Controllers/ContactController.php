<?php

namespace App\Http\Controllers;

use App\Mail\ContactInquiryMail;
use App\Models\Inquiry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

class ContactController extends Controller
{
    public function show(): View
    {
        return view('marketing.contact');
    }

    /**
     * Saves the message in the Super Admin's Enquiries inbox, then emails an alert.
     * Because the message is already saved, a mail failure never loses it.
     */
    public function send(Request $request): RedirectResponse
    {
        // Silent honeypot check for automated spam bots
        if ($request->filled('website')) {
            return back()->with('success', 'Thank you for reaching out! We have received your message and will reply shortly.');
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150'],
            'phone' => ['nullable', 'string', 'max:40'],
            'company' => ['nullable', 'string', 'max:150'],
            'topic' => ['required', Rule::in(Inquiry::TOPICS)],
            'message' => ['required', 'string', 'min:10', 'max:3000'],
        ]);

        Inquiry::create($data + [
            'status' => Inquiry::STATUS_NEW,
            'ip_address' => $request->ip(),
            'user_agent' => Str::limit((string) $request->userAgent(), 250, ''),
        ]);

        try {
            Mail::to(cms('site.inquiry_email'))->send(new ContactInquiryMail($data));
        } catch (Throwable $e) {
            Log::warning('Contact enquiry alert email failed (enquiry is saved)', [
                'sender' => $data['email'],
                'error' => $e->getMessage(),
            ]);
        }

        return back()->with('success', 'Thank you, '.$data['name'].'! '.cms('contact.success_message'));
    }
}
