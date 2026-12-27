<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One attempt to pay a plan invoice through Lenco (mobile money prompt or the card / mobile money checkout). */
class LencoPayment extends Model
{
    public const OPERATORS = ['mtn' => 'MTN MoMo', 'airtel' => 'Airtel Money', 'zamtel' => 'Zamtel Kwacha'];

    public const OPEN_STATUSES = ['pending', 'pay-offline'];

    protected $fillable = [
        'reference', 'company_profile_id', 'subscription_invoice_id', 'amount', 'currency', 'channel',
        'phone', 'operator', 'status', 'initiated_by',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'amount_received' => 'decimal:2',
            'paid_at' => 'datetime',
            'last_checked_at' => 'datetime',
        ];
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(SubscriptionInvoice::class, 'subscription_invoice_id');
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(CompanyProfile::class, 'company_profile_id');
    }

    public function isOpen(): bool
    {
        return in_array($this->status, self::OPEN_STATUSES, true);
    }
}
