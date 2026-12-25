<?php

namespace App\Models;

use App\Mail\VerifyEmailMail;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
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

    /** Every employer this back-office user may work in (see company_user). */
    public function memberships(): HasMany
    {
        return $this->hasMany(CompanyMembership::class);
    }

    /** Active memberships in approved employers, active company first. */
    public function switchableMemberships()
    {
        return $this->memberships()->whereNull('deactivated_at')->with('company')->get()
            ->filter(fn (CompanyMembership $m) => $m->company !== null)
            ->sortBy(fn (CompanyMembership $m) => [$m->company_profile_id === $this->company_profile_id ? 0 : 1, $m->company->name])
            ->values();
    }

    /**
     * Back-office users with an active membership of the company (optionally one role),
     * whichever company they currently have open.
     */
    public function scopeStaffOf(Builder $query, int $companyId, ?string $role = null): Builder
    {
        return $query->whereNull('users.deactivated_at')
            ->whereHas('memberships', fn ($m) => $m->where('company_profile_id', $companyId)
                ->whereNull('deactivated_at')
                ->when($role, fn ($r) => $r->where('role', $role)));
    }

    /** Make another employer the active one. Refuses companies the user is not an active member of. */
    public function switchCompany(CompanyProfile $company): void
    {
        $membership = $this->memberships()->where('company_profile_id', $company->id)->whereNull('deactivated_at')->first();
        abort_unless($membership && $company->isApproved(), 403, 'You do not have access to that company.');

        $this->forceFill(['company_profile_id' => $company->id, 'role' => $membership->role])->save();
        $this->setRelation('company', $company);
    }

    protected static function booted(): void
    {
        // Keep the active company's membership in step with users.role / users.company_profile_id,
        // so code that creates or edits staff users directly (onboarding, seeders, tests) stays correct.
        static::saved(function (User $user) {
            if (! $user->company_profile_id || ! array_key_exists($user->role, self::TEAM_ROLES)) {
                return;
            }
            if (! $user->wasRecentlyCreated && ! $user->wasChanged(['company_profile_id', 'role'])) {
                return;
            }
            CompanyMembership::updateOrCreate(
                ['user_id' => $user->id, 'company_profile_id' => $user->company_profile_id],
                ['role' => $user->role, 'invited_by' => $user->invited_by]
            );
        });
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
