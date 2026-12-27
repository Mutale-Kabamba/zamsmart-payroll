<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BenefitScheme extends Model
{
    use BelongsToCompany;

    public const TYPES = [
        'health_insurance' => 'Health Insurance',
        'pension' => 'Pension Scheme',
    ];

    public const CALCULATION_TYPES = [
        'fixed' => 'Fixed amount (ZMW)',
        'percentage_basic' => '% of Basic Salary',
        'percentage_gross' => '% of Gross Pay',
    ];

    public const SCHEME_CATEGORIES = [
        'statutory_pre_2000' => 'Pre-2000 Statutory Fund (PSPF/LASF)',
        'public_ops_2026' => 'Public Service OPS (2026 — Supplementary)',
        'private_supplementary' => 'Private Occupational Scheme (Supplementary)',
    ];

    public const QUICK_PROVIDERS = [
        ['type' => 'pension', 'scheme_category' => 'statutory_pre_2000', 'name' => 'PSPF Pension (Pre-2000)', 'provider_name' => 'PSPF', 'calculation_type' => 'percentage_basic', 'employee_rate' => 5, 'employer_rate' => 5],
        ['type' => 'pension', 'scheme_category' => 'statutory_pre_2000', 'name' => 'LASF Pension (Pre-2000)', 'provider_name' => 'LASF', 'calculation_type' => 'percentage_basic', 'employee_rate' => 5, 'employer_rate' => 5],
        ['type' => 'pension', 'scheme_category' => 'public_ops_2026', 'name' => 'Occupational Pension Scheme (OPS 2026)', 'provider_name' => 'OPS', 'calculation_type' => 'percentage_basic', 'employee_rate' => 5, 'employer_rate' => 5],
        ['type' => 'pension', 'scheme_category' => 'private_supplementary', 'name' => 'Saturnia Regna Pension', 'provider_name' => 'Saturnia Regna', 'calculation_type' => 'percentage_basic', 'employee_rate' => 5, 'employer_rate' => 5],
        ['type' => 'pension', 'scheme_category' => 'private_supplementary', 'name' => 'Prudential Pension', 'provider_name' => 'Prudential Zambia', 'calculation_type' => 'percentage_basic', 'employee_rate' => 5, 'employer_rate' => 5],
        ['type' => 'pension', 'scheme_category' => 'private_supplementary', 'name' => 'Madison Life Pension', 'provider_name' => 'Madison Life', 'calculation_type' => 'percentage_basic', 'employee_rate' => 5, 'employer_rate' => 5],
        ['type' => 'health_insurance', 'scheme_category' => null, 'name' => 'Madison Health Insurance', 'provider_name' => 'Madison Health', 'calculation_type' => 'fixed', 'employee_rate' => 350, 'employer_rate' => 650],
        ['type' => 'health_insurance', 'scheme_category' => null, 'name' => 'Prudential Health Insurance', 'provider_name' => 'Prudential Health', 'calculation_type' => 'fixed', 'employee_rate' => 400, 'employer_rate' => 800],
        ['type' => 'health_insurance', 'scheme_category' => null, 'name' => 'Cigna Health Cover', 'provider_name' => 'Cigna', 'calculation_type' => 'fixed', 'employee_rate' => 500, 'employer_rate' => 1000],
        ['type' => 'health_insurance', 'scheme_category' => null, 'name' => 'Hollard Health Cover', 'provider_name' => 'Hollard', 'calculation_type' => 'fixed', 'employee_rate' => 350, 'employer_rate' => 650],
    ];

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'employee_rate' => 'float',
            'employer_rate' => 'float',
            'monthly_ceiling' => 'float',
            'tax_deductible' => 'boolean',
            'zra_approved_confirmed' => 'boolean',
            'requires_consent' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(EmployeeBenefitEnrollment::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderBy('type')->orderBy('name');
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? ucfirst($this->type);
    }

    /** Computes [employee_amount, employer_amount] for a given basic and gross salary in ZMW. */
    public function calculateFor(float $basicSalary, float $grossPay, ?float $empOverride = null, ?float $erOverride = null): array
    {
        $empRate = $empOverride !== null ? $empOverride : (float) $this->employee_rate;
        $erRate = $erOverride !== null ? $erOverride : (float) $this->employer_rate;

        if ($this->calculation_type === 'fixed') {
            return [round(max(0, $empRate), 2), round(max(0, $erRate), 2)];
        }

        $base = $this->calculation_type === 'percentage_gross' ? $grossPay : $basicSalary;
        if ($this->monthly_ceiling !== null && $this->monthly_ceiling > 0) {
            $base = min($base, (float) $this->monthly_ceiling);
        }

        return [
            round(max(0, $base * ($empRate / 100)), 2),
            round(max(0, $base * ($erRate / 100)), 2),
        ];
    }
}
