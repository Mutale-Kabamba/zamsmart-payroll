<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BankDetailChange extends Model
{
    use BelongsToCompany;

    /** Employee columns that decide where pay goes. */
    public const FIELDS = [
        'payment_method' => 'Payment method',
        'bank_name' => 'Bank / provider',
        'bank_branch' => 'Branch',
        'bank_sort_code' => 'Sort code',
        'bank_account_no' => 'Account / mobile number',
    ];

    public const PAYMENT_METHODS = ['bank' => 'Bank transfer', 'mobile_money' => 'Mobile money', 'cash' => 'Cash'];

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'previous' => 'array',
            'proposed' => 'array',
            'decided_at' => 'datetime',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    /** @return array<string, array{label: string, from: ?string, to: ?string}> only the fields that change */
    public function diff(): array
    {
        $rows = [];
        foreach (self::FIELDS as $field => $label) {
            $from = $this->previous[$field] ?? null;
            $to = $this->proposed[$field] ?? null;
            if ((string) $from !== (string) $to) {
                $rows[$field] = [
                    'label' => $label,
                    'from' => $field === 'payment_method' ? (self::PAYMENT_METHODS[$from] ?? $from) : $from,
                    'to' => $field === 'payment_method' ? (self::PAYMENT_METHODS[$to] ?? $to) : $to,
                ];
            }
        }

        return $rows;
    }
}
