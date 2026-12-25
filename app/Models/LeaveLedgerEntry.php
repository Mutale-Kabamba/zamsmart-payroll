<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LeaveLedgerEntry extends Model
{
    use BelongsToCompany;

    protected $table = 'leave_ledger';

    protected $guarded = [];

    public const ENTRY_TYPES = [
        'opening' => 'Opening balance',
        'accrual' => 'Earned (payroll)',
        'taken' => 'Leave taken',
        'adjustment' => 'Adjustment',
        'reversal' => 'Reversal',
    ];

    protected function casts(): array
    {
        return ['days' => 'float', 'balance_after' => 'float'];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function typeLabel(): string
    {
        return self::ENTRY_TYPES[$this->entry_type] ?? ucfirst($this->entry_type);
    }
}
