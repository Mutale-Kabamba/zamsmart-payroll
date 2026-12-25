<?php

namespace App\Models;

use App\Mail\VerifyEmailMail;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;

#[Fillable(['name', 'email', 'phone', 'job_title', 'avatar_path', 'password', 'role', 'company_profile_id', 'invited_by'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /** ZamSmart platform operator: verifies employers, never sees employer data. */
    public const ROLE_SUPER_ADMIN = 'super_admin';

    /** Employer leadership (Director, Manager, Founder…): full access, approves and locks payroll. */
    public const ROLE_ADMIN = 'admin';

    /** Employer HR / Accountant: people, documents, leave and preparing payroll; cannot approve or change settings. */
    public const ROLE_HR = 'hr';

    /** Roles an employer admin can give team members. */
    public const TEAM_ROLES = [self::ROLE_ADMIN => 'Admin (Director / Manager)', self::ROLE_HR => 'HR / Accountant'];

    public const ROLE_EMPLOYEE = 'employee';

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'must_change_password' => 'boolean',
            'deactivated_at' => 'datetime',
        ];
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === self::ROLE_SUPER_ADMIN;
    }

    /** Employer administrator (not the platform super admin). */
    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isHr(): bool
    {
        return $this->role === self::ROLE_HR;
    }

    /** Employer back-office user: an admin or HR / Accountant (not an employee, not the super admin). */
    public function isEmployerStaff(): bool
    {
        return $this->isAdmin() || $this->isHr();
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(CompanyProfile::class, 'company_profile_id');
    }

    public function employee(): HasOne
    {
        return $this->hasOne(Employee::class);
    }

    public function initials(): string
    {
        $parts = preg_split('/\s+/', trim((string) $this->name)) ?: [];
        $first = strtoupper(substr($parts[0] ?? 'U', 0, 1));
        $last = count($parts) > 1 ? strtoupper(substr(end($parts), 0, 1)) : '';

        return $first.$last;
    }

    public function roleLabel(): string
    {
        return match ($this->role) {
            self::ROLE_SUPER_ADMIN => 'Super Admin',
            self::ROLE_ADMIN => 'Employer Admin',
            self::ROLE_HR => 'HR / Accountant',
            default => 'Employee',
        };
    }

    /** True when email verification is switched on and this user hasn't confirmed their address yet. */
    public function needsEmailVerification(): bool
    {
        return (bool) config('auth.verification.required') && ! $this->hasVerifiedEmail();
    }

    /** Signed, expiring link that confirms this user's current email address. */
    public function emailVerificationUrl(): string
    {
        return URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes((int) config('auth.verification.expire', 60)),
            ['id' => $this->getKey(), 'hash' => sha1($this->getEmailForVerification())],
        );
    }

    /** Sends the branded ZamSmart verification email (replaces Laravel's default notification). */
    public function sendEmailVerificationNotification(): void
    {
        Mail::to($this->email)->send(new VerifyEmailMail($this, $this->emailVerificationUrl()));
    }

    /** Where this user lands after signing in. */
    public function homeRoute(): string
    {
        if ($this->must_change_password) {
            return route('password.change');
        }

        if ($this->needsEmailVerification()) {
            return route('verification.notice');
        }

        if ($this->isSuperAdmin()) {
            return route('platform.dashboard');
        }

        if (! $this->company?->isApproved()) {
            return route('account.status');
        }

        return route($this->isEmployerStaff() ? 'dashboard' : 'portal.index');
    }
}
