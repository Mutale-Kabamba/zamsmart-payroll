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
#[Hidden(['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes'])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /** ZamSmart platform operator: verifies employers, never sees employer data. */
    public const ROLE_SUPER_ADMIN = 'super_admin';

    /** Employer leadership (Director, Manager, Founder…): full access, approves and locks payroll. */
    public const ROLE_ADMIN = 'admin';

    /** Employer HR / Accountant (legacy alias inheriting HR Manager + Payroll Officer). */
    public const ROLE_HR = 'hr';

    /** Employer HR Manager: people, contracts, documents, leave, attendance. */
    public const ROLE_HR_MANAGER = 'hr_manager';

    /** Employer Payroll / Finance Officer: payroll prep, adjustments, loans, statutory returns. */
    public const ROLE_PAYROLL_OFFICER = 'payroll_officer';

    /** Employer Approver / Executive: views reports and acts on Check / Approve steps. */
    public const ROLE_APPROVER = 'approver';

    /** Employer Viewer / Auditor: read-only access across payroll, reports, and audit logs. */
    public const ROLE_VIEWER = 'viewer';

    public const STAFF_ROLES = [
        self::ROLE_ADMIN,
        self::ROLE_HR,
        self::ROLE_HR_MANAGER,
        self::ROLE_PAYROLL_OFFICER,
        self::ROLE_APPROVER,
        self::ROLE_VIEWER,
    ];

    /** Roles an employer admin can give team members. */
    public const TEAM_ROLES = [
        self::ROLE_ADMIN => 'Admin (Director / MD)',
        self::ROLE_HR_MANAGER => 'HR Manager',
        self::ROLE_PAYROLL_OFFICER => 'Payroll / Finance Officer',
        self::ROLE_APPROVER => 'Approver / Executive',
        self::ROLE_VIEWER => 'Viewer / Auditor (Read-only)',
        self::ROLE_HR => 'HR / Accountant (Combined)',
    ];

    public const ROLE_EMPLOYEE = 'employee';

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'must_change_password' => 'boolean',
            'deactivated_at' => 'datetime',
            'two_factor_secret' => 'encrypted',
            'two_factor_recovery_codes' => 'encrypted:array',
            'two_factor_confirmed_at' => 'datetime',
            'two_factor_last_step' => 'integer',
        ];
    }

    /** Has a confirmed authenticator app. */
    public function hasTwoFactor(): bool
    {
        return $this->two_factor_confirmed_at !== null && filled($this->two_factor_secret);
    }

    /** Super Admin and employer Admin / HR must set up two-factor sign-in (when enforcement is on). */
    public function requiresTwoFactor(): bool
    {
        return (bool) config('security.two_factor.enforce')
            && in_array($this->role, config('security.two_factor.required_roles', []), true);
    }

    /** Checks an authenticator code (refusing replays) or a one-time recovery code, and records its use. */
    public function verifyTwoFactorCode(string $code): bool
    {
        if (! $this->hasTwoFactor()) {
            return false;
        }

        if ($step = \App\Support\Totp::verify($this->two_factor_secret, $code, $this->two_factor_last_step)) {
            $this->forceFill(['two_factor_last_step' => $step])->save();

            return true;
        }

        $normalised = strtolower(preg_replace('/[^A-Za-z0-9]/', '', $code));
        foreach ((array) $this->two_factor_recovery_codes as $i => $hash) {
            if (strlen($normalised) === 10 && \Illuminate\Support\Facades\Hash::check($normalised, $hash)) {
                $codes = (array) $this->two_factor_recovery_codes;
                unset($codes[$i]);
                $this->forceFill(['two_factor_recovery_codes' => array_values($codes)])->save();
                \Illuminate\Support\Facades\Log::notice('Two-factor recovery code used', ['user_id' => $this->id, 'left' => count($codes)]);

                return true;
            }
        }

        return false;
    }

    /** Makes 8 new recovery codes (stored hashed) and returns them in readable form, once. */
    public function regenerateRecoveryCodes(): array
    {
        $plain = collect(range(1, 8))->map(fn () => strtolower(\Illuminate\Support\Str::random(10)))->all();
        $this->forceFill(['two_factor_recovery_codes' => array_map(fn ($c) => \Illuminate\Support\Facades\Hash::make($c), $plain)])->save();

        return array_map(fn ($c) => substr($c, 0, 5).'-'.substr($c, 5), $plain);
    }

    public function disableTwoFactor(): void
    {
        $this->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
            'two_factor_last_step' => null,
        ])->save();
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

    /** Employer back-office user (not an employee, not the super admin). */
    public function isEmployerStaff(): bool
    {
        return in_array($this->role, self::STAFF_ROLES, true);
    }

    /** Active custom OrgRole attached to this user's membership in the given (or active) company. */
    public function activeOrgRole(?int $companyId = null): ?OrgRole
    {
        $companyId ??= $this->company_profile_id;
        if (! $companyId) {
            return null;
        }

        $membership = $this->memberships()
            ->where('company_profile_id', $companyId)
            ->whereNull('deactivated_at')
            ->first();

        return $membership?->org_role_id
            ? OrgRole::withoutGlobalScopes()->find($membership->org_role_id)
            : null;
    }

    /** Check a granular org permission, honoring custom OrgRole first, then built-in role defaults. */
    public function hasOrgPermission(string $permission): bool
    {
        if ($this->isSuperAdmin() || $this->isAdmin()) {
            return true;
        }

        if ($orgRole = $this->activeOrgRole()) {
            return $orgRole->hasPermission($permission);
        }

        $perms = match ($this->role) {
            self::ROLE_HR => array_values(array_unique(array_merge(
                OrgRole::BUILT_IN_DEFAULTS['hr_manager']['permissions'],
                OrgRole::BUILT_IN_DEFAULTS['payroll_officer']['permissions'],
            ))),
            self::ROLE_HR_MANAGER => OrgRole::BUILT_IN_DEFAULTS['hr_manager']['permissions'],
            self::ROLE_PAYROLL_OFFICER => OrgRole::BUILT_IN_DEFAULTS['payroll_officer']['permissions'],
            self::ROLE_APPROVER => OrgRole::BUILT_IN_DEFAULTS['approver']['permissions'],
            self::ROLE_VIEWER => OrgRole::BUILT_IN_DEFAULTS['viewer']['permissions'],
            default => [],
        };

        return in_array('*', $perms, true) || in_array($permission, $perms, true);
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
        if ($this->isEmployerStaff() && ($orgRole = $this->activeOrgRole())) {
            return $orgRole->name;
        }

        return match ($this->role) {
            self::ROLE_SUPER_ADMIN => 'Super Admin',
            self::ROLE_ADMIN => 'Employer Admin',
            self::ROLE_HR_MANAGER => 'HR Manager',
            self::ROLE_PAYROLL_OFFICER => 'Payroll / Finance',
            self::ROLE_APPROVER => 'Approver / Executive',
            self::ROLE_VIEWER => 'Viewer / Auditor',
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
