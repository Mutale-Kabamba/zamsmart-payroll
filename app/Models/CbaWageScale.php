<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Employer-specific Collective Bargaining Agreement (CBA) / Joint Industrial Council (JIC)
 * minimum wage floor. When active for a grade, it overrides the default statutory order floor.
 */
class CbaWageScale extends Model
{
    use BelongsToCompany;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'monthly_minimum' => 'float',
            'hourly_minimum' => 'float',
            'effective_from' => 'date',
            'effective_to' => 'date',
            'is_active' => 'boolean',
        ];
    }

    public function scopeEffectiveOn(Builder $query, string|CarbonInterface $date): Builder
    {
        $d = $date instanceof CarbonInterface ? $date->toDateString() : $date;

        return $query->where('is_active', true)
            ->where(fn ($q) => $q->whereNull('effective_from')->orWhereDate('effective_from', '<=', $d))
            ->where(fn ($q) => $q->whereNull('effective_to')->orWhereDate('effective_to', '>=', $d));
    }
}
