<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A non-employee paid for services: withholding tax instead of PAYE, no NAPSA / NHIMA. */
class Contractor extends Model
{
    use BelongsToCompany;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['is_resident' => 'boolean', 'is_active' => 'boolean', 'wht_rate' => 'float'];
    }

    public function payments(): HasMany
    {
        return $this->hasMany(ContractorPayment::class);
    }

    /** Rate to withhold: the contractor's own (e.g. exemption certificate) or the statutory rate. */
    public function effectiveWhtRate(?StatutoryRuleVersion $rules): float
    {
        if ($this->wht_rate !== null) {
            return (float) $this->wht_rate;
        }

        return (float) ($this->is_resident ? ($rules?->wht_rate ?? 0.15) : ($rules?->wht_rate_non_resident ?? 0.20));
    }
}
