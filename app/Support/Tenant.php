<?php

namespace App\Support;

use App\Models\CompanyProfile;
use App\Models\User;
use Closure;
use Illuminate\Support\Facades\Auth;

/**
 * Resolves which employer (company) the current code is acting for.
 *
 * - In a web request the employer comes from the signed-in user.
 * - Super admins have no employer: tenant data is hidden from them entirely.
 * - CLI / seeders / jobs use Tenant::run($company, fn) to act for one employer.
 * - Guests (e.g. the signed WhatsApp payslip link) have no tenant and no scope;
 *   those routes must resolve the employer from the record itself.
 */
class Tenant
{
    private static ?CompanyProfile $override = null;

    /** Mode used by the global scope. */
    public const MODE_COMPANY = 'company';

    public const MODE_NONE = 'none';      // hide all tenant rows

    public const MODE_UNSCOPED = 'unscoped'; // guest / CLI without an override

    public static function company(): ?CompanyProfile
    {
        if (self::$override) {
            return self::$override;
        }

        $user = self::user();

        return $user?->company_profile_id ? $user->company : null;
    }

    public static function id(): ?int
    {
        if (self::$override) {
            return self::$override->id;
        }

        return self::user()?->company_profile_id;
    }

    /**
     * How tenant models should be scoped right now.
     *
     * @return array{0: string, 1: ?int}
     */
    public static function scope(): array
    {
        if (self::$override) {
            return [self::MODE_COMPANY, self::$override->id];
        }

        $user = self::user();

        if (! $user) {
            return [self::MODE_UNSCOPED, null];
        }

        if ($user->isSuperAdmin() || ! $user->company_profile_id) {
            return [self::MODE_NONE, null];
        }

        return [self::MODE_COMPANY, $user->company_profile_id];
    }

    /**
     * Run a callback acting as the given employer (CLI, seeders, jobs, tests).
     */
    public static function run(CompanyProfile $company, Closure $callback): mixed
    {
        $previous = self::$override;
        self::$override = $company;

        try {
            return $callback($company);
        } finally {
            self::$override = $previous;
        }
    }

    /** Act as an employer until forget() is called (tests, long-running CLI tasks). */
    public static function set(?CompanyProfile $company): void
    {
        self::$override = $company;
    }

    public static function forget(): void
    {
        self::$override = null;
    }

    private static function user(): ?User
    {
        // Avoid resolving the guard before the app has a request/session (e.g. early boot).
        if (! app()->bound('auth')) {
            return null;
        }

        /** @var User|null $user */
        $user = Auth::user();

        return $user;
    }
}
