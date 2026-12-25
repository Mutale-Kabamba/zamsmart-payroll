<?php

namespace App\Services;

use App\Mail\EmployeePortalInviteMail;
use App\Mail\EmployerAwaitingVerificationMail;
use App\Mail\EmployerInvitedMail;
use App\Mail\EmployerStatusMail;
use App\Models\CompanyProfile;
use App\Models\CompanyVerificationDocument;
use App\Models\User;
use Illuminate\Contracts\Mail\Mailable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

/**
 * Employer lifecycle: sign-up, Super Admin verification, suspension, and
 * Super-Admin-registered employers. All status changes go through here.
 */
class EmployerOnboardingService
{
    public const COMPANY_FIELDS = [
        'name', 'tpin', 'pacra_number', 'napsa_employer_no', 'nhima_employer_no',
        'address', 'town', 'phone', 'email',
    ];

    /**
     * Public sign-up: employer starts as pending until the Super Admin verifies it.
     *
     * @param  array<string, UploadedFile|null>  $documents  keyed by CompanyVerificationDocument type
     */
    public function register(array $company, array $admin, array $documents): User
    {
        $user = DB::transaction(function () use ($company, $admin, $documents) {
            $profile = CompanyProfile::create(array_merge($this->companyDefaults(), $this->only($company), [
                'status' => CompanyProfile::STATUS_PENDING,
                'submitted_at' => now(),
            ]));

            $this->storeDocuments($profile, $documents);

            return User::create([
                'name' => $admin['name'],
                'email' => $admin['email'],
                'password' => $admin['password'],
                'role' => User::ROLE_ADMIN,
                'company_profile_id' => $profile->id,
            ]);
        });

        if ($user->needsEmailVerification()) {
            // The application only reaches the Super Admin once the applicant confirms their email (see emailVerified()).
            $this->sendVerificationLink($user);
        } else {
            $this->announceApplication($user);
        }

        return $user;
    }

    /** Called once a user confirms their email; a pending applicant's application then goes to the Super Admin. */
    public function emailVerified(User $user): void
    {
        if ($user->isAdmin() && $user->company?->isPending()) {
            $this->announceApplication($user);
        }
    }

    public function sendVerificationLink(User $user): void
    {
        try {
            $user->sendEmailVerificationNotification();
        } catch (Throwable $e) {
            Log::warning('Verification email failed', ['to' => $user->email, 'error' => $e->getMessage()]);
        }
    }

    /** Emails a new employee their sign-in details, temporary password and (if required) the confirm-email link. */
    public function sendEmployeePortalInvite(User $user, string $temporaryPassword): void
    {
        $verifyUrl = $user->needsEmailVerification() ? $user->emailVerificationUrl() : null;

        $this->send($user->email, new EmployeePortalInviteMail($user, $user->company, $temporaryPassword, $verifyUrl));
    }

    /**
     * HR resends an employee's login details: a fresh temporary password (the old one stops
     * working) that must be changed at next sign-in, plus a new confirm link if still needed.
     * The new password is only saved once the email has been sent, so a mail failure
     * never leaves the employee with a password they don't know. Returns an error message, or null.
     */
    public function resendEmployeePortalLogin(User $user): ?string
    {
        $temporaryPassword = Str::password(12, symbols: false);
        $verifyUrl = $user->needsEmailVerification() ? $user->emailVerificationUrl() : null;

        try {
            Mail::to($user->email)->send(new EmployeePortalInviteMail($user, $user->company, $temporaryPassword, $verifyUrl));
        } catch (Throwable $e) {
            Log::warning('Employee login details email failed', ['user_id' => $user->id, 'error' => $e->getMessage()]);

            return 'The email could not be sent, so the password was not changed. Please try again in a few minutes.';
        }

        $user->forceFill([
            'password' => Hash::make($temporaryPassword),
            'must_change_password' => true,
            'remember_token' => Str::random(60),
        ])->save();

        return null;
    }

    private function announceApplication(User $user): void
    {
        $company = $user->company;
        $this->send($user->email, new EmployerStatusMail($company, 'received', $user->name));
        $this->notifySuperAdmins(new EmployerAwaitingVerificationMail($company, resubmitted: false));
    }

    /**
     * Super Admin registers an employer directly: approved straight away, and the
     * employer's admin receives an email to set their own password.
     *
     * @param  array<string, UploadedFile|null>  $documents
     */
    public function registerBySuperAdmin(array $company, array $admin, array $documents, User $superAdmin): CompanyProfile
    {
        [$profile, $user] = DB::transaction(function () use ($company, $admin, $documents, $superAdmin) {
            $profile = CompanyProfile::create(array_merge($this->companyDefaults(), $this->only($company), [
                'status' => CompanyProfile::STATUS_APPROVED,
                'submitted_at' => now(),
                'verified_at' => now(),
                'verified_by' => $superAdmin->id,
            ]));

            $this->storeDocuments($profile, $documents);

            $user = User::create([
                'name' => $admin['name'],
                'email' => $admin['email'],
                // Unusable random password until they set their own from the invite link.
                'password' => Hash::make(Str::random(64)),
                'role' => User::ROLE_ADMIN,
                'company_profile_id' => $profile->id,
            ]);

            return [$profile, $user];
        });

        $profile->seedDefaults();
        $this->sendInvite($user);

        return $profile;
    }

    public function sendInvite(User $user): void
    {
        $token = Password::broker('invites')->createToken($user);
        $url = route('password.set', ['token' => $token, 'email' => $user->email]);

        $this->send($user->email, new EmployerInvitedMail($user->company, $user, $url));
    }

    public function approve(CompanyProfile $company, User $superAdmin): void
    {
        $this->assertStatus($company, [CompanyProfile::STATUS_PENDING, CompanyProfile::STATUS_REJECTED]);

        if (config('auth.verification.required') && ! $company->admins()->whereNotNull('email_verified_at')->exists()) {
            throw new RuntimeException('The applicant has not confirmed their email address yet, so this employer cannot be approved.');
        }

        $company->update([
            'status' => CompanyProfile::STATUS_APPROVED,
            'verified_at' => now(),
            'verified_by' => $superAdmin->id,
            'rejection_reason' => null,
            'suspended_reason' => null,
        ]);

        $company->seedDefaults();
        $this->notifyAdmins($company, 'approved');
    }

    public function reject(CompanyProfile $company, User $superAdmin, string $reason): void
    {
        $this->assertStatus($company, [CompanyProfile::STATUS_PENDING]);

        $company->update([
            'status' => CompanyProfile::STATUS_REJECTED,
            'verified_at' => now(),
            'verified_by' => $superAdmin->id,
            'rejection_reason' => $reason,
        ]);

        $this->notifyAdmins($company, 'rejected');
    }

    public function suspend(CompanyProfile $company, User $superAdmin, string $reason): void
    {
        $this->assertStatus($company, [CompanyProfile::STATUS_APPROVED]);

        $company->update([
            'status' => CompanyProfile::STATUS_SUSPENDED,
            'verified_by' => $superAdmin->id,
            'suspended_reason' => $reason,
        ]);

        $this->notifyAdmins($company, 'suspended');
    }

    public function reactivate(CompanyProfile $company, User $superAdmin): void
    {
        $this->assertStatus($company, [CompanyProfile::STATUS_SUSPENDED]);

        $company->update([
            'status' => CompanyProfile::STATUS_APPROVED,
            'verified_by' => $superAdmin->id,
            'suspended_reason' => null,
        ]);

        $this->notifyAdmins($company, 'reactivated');
    }

    /**
     * A rejected employer corrects its details / documents and applies again.
     *
     * @param  array<string, UploadedFile|null>  $documents
     */
    public function resubmit(CompanyProfile $company, array $details, array $documents): void
    {
        $this->assertStatus($company, [CompanyProfile::STATUS_REJECTED]);

        DB::transaction(function () use ($company, $details, $documents) {
            $company->update(array_merge($this->only($details), [
                'status' => CompanyProfile::STATUS_PENDING,
                'submitted_at' => now(),
            ]));

            $this->storeDocuments($company, $documents);
        });

        $this->notifySuperAdmins(new EmployerAwaitingVerificationMail($company->fresh(), resubmitted: true));
    }

    /**
     * @param  array<string, UploadedFile|null>  $documents
     */
    private function storeDocuments(CompanyProfile $company, array $documents): void
    {
        foreach ($documents as $type => $file) {
            if (! $file instanceof UploadedFile || ! array_key_exists($type, CompanyVerificationDocument::TYPES)) {
                continue;
            }

            $ext = strtolower($file->getClientOriginalExtension() ?: $file->guessExtension() ?: 'bin');
            $path = $file->storeAs(
                $company->storagePath('verification'),
                $type.'-'.now()->format('YmdHis').'-'.Str::random(6).'.'.$ext,
                config('filesystems.default'),
            );

            $company->verificationDocuments()->create([
                'type' => $type,
                'file_path' => $path,
                'original_filename' => $file->getClientOriginalName(),
                'mime_type' => $file->getClientMimeType() ?: $file->getMimeType(),
                'file_size' => $file->getSize(),
            ]);
        }
    }

    private function only(array $data): array
    {
        return array_intersect_key($data, array_flip(self::COMPANY_FIELDS));
    }

    private function companyDefaults(): array
    {
        return ['pay_day' => 28, 'wcfcb_rate' => 0.0150, 'sdl_applicable' => false];
    }

    private function assertStatus(CompanyProfile $company, array $allowed): void
    {
        if (! in_array($company->status, $allowed, true)) {
            throw new RuntimeException("This action is not available for an employer that is {$company->status}.");
        }
    }

    private function notifyAdmins(CompanyProfile $company, string $event): void
    {
        foreach ($company->admins()->get() as $admin) {
            $this->send($admin->email, new EmployerStatusMail($company, $event, $admin->name));
        }
    }

    private function notifySuperAdmins(Mailable $mail): void
    {
        foreach (User::where('role', User::ROLE_SUPER_ADMIN)->pluck('email') as $email) {
            $this->send($email, clone $mail);
        }
    }

    /** Email failures must never block onboarding; they are logged instead. */
    private function send(string $to, Mailable $mail): void
    {
        try {
            Mail::to($to)->send($mail);
        } catch (Throwable $e) {
            Log::warning('Employer onboarding email failed', ['to' => $to, 'mail' => $mail::class, 'error' => $e->getMessage()]);
        }
    }
}
