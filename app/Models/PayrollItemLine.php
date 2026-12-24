<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PayrollItemLine extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'rate' => 'float',
            'quantity' => 'float',
            'amount' => 'float',
            'is_taxable' => 'boolean',
            'is_pro_rata' => 'boolean',
            'consent_signed' => 'boolean',
            'save_to_contract' => 'boolean',
        ];
    }

    public function payrollItem(): BelongsTo
    {
        return $this->belongsTo(PayrollItem::class);
    }

    public function payComponent(): BelongsTo
    {
        return $this->belongsTo(PayComponent::class);
    }
}
