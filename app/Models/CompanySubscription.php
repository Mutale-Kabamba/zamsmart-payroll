<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CompanySubscription extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'trial_ends_at' => 'datetime',
            'current_period_start' => 'date',
            'current_period_end' => 'date',
            'custom_monthly_price' => 'float',
            'custom_included_staff' => 'integer',
            'custom_extra_staff_rate' => 'float',
            'bureau_discount_pct' => 'integer',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(CompanyProfile::class, 'company_profile_id');
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(SubscriptionInvoice::class)->latest();
    }

    public function isTrialing(): bool
    {
        return $this->status === 'trialing' && $this->trial_ends_at && $this->trial_ends_at->isFuture();
    }

    public function isActivePaid(): bool
    {
        if ($this->status !== 'active') {
            return false;
        }

        return ! $this->current_period_end || $this->current_period_end->endOfDay()->isFuture();
    }

    public function planConfig(): array
    {
        return config("plans.plans.{$this->plan_slug}", config('plans.plans.starter'));
    }

    public function planName(): string
    {
        return $this->planConfig()['name'] ?? ucfirst($this->plan_slug);
    }
}
