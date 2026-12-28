<?php

namespace App\Models;

use App\Support\Tenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * An employer on the ZamSmart platform (the tenant).
 */
class CompanyProfile extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    public const STATUS_SUSPENDED = 'suspended';

    public const STATUSES = [self::STATUS_PENDING, self::STATUS_APPROVED, self::STATUS_REJECTED, self::STATUS_SUSPENDED];

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'wcfcb_rate' => 'float',
            'sdl_applicable' => 'boolean',
            'require_dual_approval' => 'boolean',
            'attendance_enabled' => 'boolean',
            'attendance_daily_hours' => 'float',
            'require_geofence_clock_in' => 'boolean',
            'auto_clock_out_after_away_minutes' => 'integer',
            'geofence_max_accuracy_m' => 'integer',
            'shift_prompts_enabled' => 'boolean',
            'employee_fields_config' => 'array',
            'custom_employee_fields' => 'array',
            'onboarding_completed_at' => 'datetime',
            'template_locked_at' => 'datetime',
            'brand_hide_zamsmart_footer' => 'boolean',
            'whatsapp_settings' => 'array',
            'pay_day' => 'integer',
            'submitted_at' => 'datetime',
            'verified_at' => 'datetime',
        ];
    }

    public function isApproved(): bool
    {
        return $this->status === self::STATUS_APPROVED;
    }

    public function whatsappAlertEnabled(string $key): bool
    {
        $settings = $this->whatsapp_settings ?? [];

        return array_key_exists($key, $settings) ? (bool) $settings[$key] : true;
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function isRejected(): bool
    {
        return $this->status === self::STATUS_REJECTED;
    }

    public function isSuspended(): bool
    {
        return $this->status === self::STATUS_SUSPENDED;
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /** The employer's HR administrators (account owners). */
    public function mailSetting(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(CompanyMailSetting::class)->withoutGlobalScopes();
    }

    public function admins(): HasMany
    {
        return $this->users()->where('role', User::ROLE_ADMIN);
    }

    public function verificationDocuments(): HasMany
    {
        return $this->hasMany(CompanyVerificationDocument::class);
    }

    public function cbaWageScales(): HasMany
    {
        return $this->hasMany(CbaWageScale::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function subscription(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(CompanySubscription::class);
    }

    public function hasFeature(string $feature): bool
    {
        return app(\App\Services\PlanGateService::class)->hasFeature($this, $feature);
    }

    /**
     * Gives a newly approved employer its default pay components and document checklist.
     */
    public function seedDefaults(): void
    {
        Tenant::run($this, function () {
            PayComponent::ensureDefaultsSeeded();
            DocumentRequirement::ensureDefaultsSeeded();
        });
    }

    /** Folder (on the local disk) holding this employer's private files. */
    public function storagePath(string $sub = ''): string
    {
        return trim("companies/{$this->id}/".trim($sub, '/'), '/');
    }
}
