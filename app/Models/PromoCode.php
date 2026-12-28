<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Promo codes & accountant referral partner links managed by the platform owner. */
class PromoCode extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'discount_pct' => 'integer',
            'commission_pct' => 'integer',
            'max_redemptions' => 'integer',
            'redemptions' => 'integer',
            'expires_at' => 'date',
            'is_active' => 'boolean',
        ];
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->endOfDay()->isPast();
    }

    public function isExhausted(): bool
    {
        return $this->max_redemptions !== null && $this->redemptions >= $this->max_redemptions;
    }

    public function referralUrl(): string
    {
        return url('/register?ref='.$this->code);
    }
}
