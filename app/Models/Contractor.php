<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A non-employee paid for services: withholding tax instead of PAYE, no NAPSA / NHIMA. */
class Contractor extends Model
{
    use BelongsToCompany;

    public const ENGAGEMENT_TYPES = [
        'individual_consultant' => 'Individual Consultant',
        'company_vendor' => 'Company / Service Vendor',
        'retainer' => 'Retainer Consultant',
    ];

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'is_resident' => 'boolean',
            'is_active' => 'boolean',
            'wht_rate' => 'float',
            'contract_end_date' => 'date',
            'has_own_tpin' => 'boolean',
            'provides_own_tools' => 'boolean',
            'invoice_based' => 'boolean',
        ];
    }

    public function isExpiringSoon(int $days = 30): bool
    {
        return $this->contract_end_date !== null
            && $this->contract_end_date->isBetween(now()->startOfDay(), now()->addDays($days)->endOfDay());
    }

    /** Flags potential ECA/ZRA misclassification when independent-contractor markers are missing. */
    public function hasMisclassificationRisk(): bool
    {
        return ! ($this->has_own_tpin && $this->invoice_based);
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
