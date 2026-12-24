<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PayrollRun extends Model
{
    use BelongsToCompany;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'pay_date' => 'date',
            'approved_at' => 'datetime',
            'total_gross' => 'float',
            'total_paye' => 'float',
            'total_napsa_employee' => 'float',
            'total_napsa_employer' => 'float',
            'total_nhima_employee' => 'float',
            'total_nhima_employer' => 'float',
            'total_sdl' => 'float',
            'total_wcfcb' => 'float',
            'total_deductions' => 'float',
            'total_net' => 'float',
            'total_employer_cost' => 'float',
        ];
    }

    public function statutoryRuleVersion(): BelongsTo
    {
        return $this->belongsTo(StatutoryRuleVersion::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(PayrollItem::class);
    }

    public function anomalyFlags(): HasMany
    {
        return $this->hasMany(AnomalyFlag::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function isLocked(): bool
    {
        return in_array($this->status, ['approved', 'paid'], true);
    }
}
