<?php

namespace App\Http\Controllers;

use App\Mail\ContactInquiryMail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;
use Throwable;

class ContactController extends Controller
{
    public function show(): View
    {
        return view('marketing.contact');
    }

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
            'topic' => ['required', 'in:General Inquiry,Request a Demo,Employer Onboarding,Compliance & Statutory Question,Technical Support'],
            'message' => ['required', 'string', 'min:10', 'max:3000'],
        ]);

        $recipient = 'zamsmartpayroll@gmail.com';

        try {
            Mail::to($recipient)->send(new ContactInquiryMail($data));
        } catch (Throwable $e) {
            Log::warning('Failed to send contact inquiry email', [
                'sender' => $data['email'],
                'error' => $e->getMessage(),
            ]);

            return back()
                ->withInput()
                ->withErrors(['mail' => 'We could not dispatch your email right now. Please try again or email us directly at '.$recipient.'.']);
        }

        return back()->with('success', 'Thank you, '.$data['name'].'! Your message has been sent and our team will get back to you shortly.');
    }
}
