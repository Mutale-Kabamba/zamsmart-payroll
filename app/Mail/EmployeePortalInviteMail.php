<?php

namespace App\Mail;

use App\Models\CompanyProfile;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Sent when HR creates an employee's portal login: sign-in email, the generated
 * temporary password (must be changed at first sign-in) and, when verification
 * is on, the link to confirm the email address.
 */
class EmployeePortalInviteMail extends CompanyMailable
{
    use Queueable;

    public readonly ?string $expiry;

    public function __construct(
        public readonly User $user,
        public readonly CompanyProfile $employer,
        public readonly string $temporaryPassword,
        public readonly ?string $verifyUrl,
    ) {
        $this->senderCompanyId = $employer->id;
        $this->expiry = $verifyUrl ? VerifyEmailMail::expiryLabel((int) config('auth.verification.expire', 60)) : null;
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: "Your {$this->employer->name} payroll portal login — ZamSmart Payroll");
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.employee-portal-invite',
            text: 'emails.text.employee-portal-invite',
        );
    }
}
