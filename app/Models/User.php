<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'role', 'company_profile_id'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /** ZamSmart platform operator: verifies employers, never sees employer data. */
    public const ROLE_SUPER_ADMIN = 'super_admin';

    /** Employer HR / payroll administrator. */
    public const ROLE_ADMIN = 'admin';

    public const ROLE_EMPLOYEE = 'employee';

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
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

    public function company(): BelongsTo
    {
        return $this->belongsTo(CompanyProfile::class, 'company_profile_id');
    }

    public function employee(): HasOne
    {
        return $this->hasOne(Employee::class);
    }

    /** Where this user lands after signing in. */
    public function homeRoute(): string
    {
        if ($this->isSuperAdmin()) {
            return route('platform.employers.index');
        }

        if (! $this->company?->isApproved()) {
            return route('account.status');
        }

        return route($this->isAdmin() ? 'dashboard' : 'portal.index');
    }
}
