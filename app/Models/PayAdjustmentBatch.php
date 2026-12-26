<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PayAdjustmentBatch extends Model
{
    use BelongsToCompany;

    public const STATUS_PENDING = 'pending_approval';

    public const STATUS_APPLIED = 'applied';

    public const STATUS_REJECTED = 'rejected';

    public const STATUS_REVERTED = 'reverted';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'target_employee_ids' => 'array',
            'rules' => 'array',
            'previous_snapshot' => 'array',
            'affected_count' => 'integer',
            'total_basic_delta' => 'float',
            'approved_at' => 'datetime',
            'reverted_at' => 'datetime',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function reverter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reverted_by');
    }

    public function payrollRun(): BelongsTo
    {
        return $this->belongsTo(PayrollRun::class);
    }

    public function scheduledAdjustments(): HasMany
    {
        return $this->hasMany(ScheduledPayAdjustment::class);
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function isApplied(): bool
    {
        return $this->status === self::STATUS_APPLIED;
    }
}
