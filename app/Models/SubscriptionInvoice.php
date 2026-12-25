<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SubscriptionInvoice extends Model
{
    public const PAYMENT_METHODS = [
        'mtn_momo' => 'MTN MoMo',
        'airtel_money' => 'Airtel Money',
        'zamtel_momo' => 'Zamtel MoMo',
        'bank_transfer' => 'Bank Transfer',
    ];

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'period_start' => 'date',
            'period_end' => 'date',
            'base_amount' => 'float',
            'active_staff_count' => 'integer',
            'extra_staff_count' => 'integer',
            'extra_staff_amount' => 'float',
            'addon_amount' => 'float',
            'discount_amount' => 'float',
            'total_amount' => 'float',
            'paid_at' => 'datetime',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(CompanyProfile::class, 'company_profile_id');
    }

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(CompanySubscription::class, 'company_subscription_id');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
