<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ScheduledPayAdjustment extends Model
{
    use BelongsToCompany;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'rate' => 'float',
            'quantity' => 'float',
            'is_taxable' => 'boolean',
            'is_pro_rata' => 'boolean',
            'consent_signed' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(PayAdjustmentBatch::class, 'pay_adjustment_batch_id');
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function scopeActiveForPeriod(Builder $query, string $period): Builder
    {
        return $query->where('is_active', true)
            ->where('start_period', '<=', $period)
            ->where('end_period', '>=', $period);
    }

    /** Format into a line array compatible with PayrollCalculatorService. */
    public function toPayrollLine(): array
    {
        return [
            'pay_component_id' => null,
            'category' => $this->category,
            'code' => $this->code,
            'name' => $this->name,
            'calculation_type' => $this->calculation_type,
            'rate' => (float) $this->rate,
            'quantity' => (float) $this->quantity,
            'is_taxable' => (bool) $this->is_taxable,
            'is_pro_rata' => (bool) $this->is_pro_rata,
            'consent_signed' => (bool) $this->consent_signed,
            'source' => 'seasonal',
            'save_to_contract' => false,
            'notes' => "Seasonal ({$this->start_period} to {$this->end_period})",
        ];
    }
}
