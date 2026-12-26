<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PayComponent extends Model
{
    use BelongsToCompany;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'default_value' => 'float',
            'is_taxable' => 'boolean',
            'is_pro_rata' => 'boolean',
            'requires_consent' => 'boolean',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function payrollItemLines(): HasMany
    {
        return $this->hasMany(PayrollItemLine::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderBy('sort_order')->orderBy('name');
    }

    public function scopeEarnings(Builder $query): Builder
    {
        return $query->where('category', 'earning');
    }

    public function scopeDeductions(Builder $query): Builder
    {
        return $query->where('category', 'deduction');
    }

    /**
     * Default Zambian payroll components catalog.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function defaultCatalog(): array
    {
        return [
            // Earnings
            ['code' => 'HOUSING', 'name' => 'Housing Allowance', 'category' => 'earning', 'calculation_type' => 'fixed', 'default_value' => 0, 'is_taxable' => true, 'is_pro_rata' => true, 'requires_consent' => false, 'sort_order' => 10],
            ['code' => 'TRANSPORT', 'name' => 'Transport Allowance', 'category' => 'earning', 'calculation_type' => 'fixed', 'default_value' => 0, 'is_taxable' => true, 'is_pro_rata' => true, 'requires_consent' => false, 'sort_order' => 20],
            ['code' => 'ACTING', 'name' => 'Acting Allowance', 'category' => 'earning', 'calculation_type' => 'percentage_basic', 'default_value' => 15, 'is_taxable' => true, 'is_pro_rata' => false, 'requires_consent' => false, 'sort_order' => 30],
            ['code' => 'BONUS', 'name' => 'Performance Bonus', 'category' => 'earning', 'calculation_type' => 'fixed', 'default_value' => 0, 'is_taxable' => true, 'is_pro_rata' => false, 'requires_consent' => false, 'sort_order' => 40],
            ['code' => 'COMMISSION', 'name' => 'Sales Commission', 'category' => 'earning', 'calculation_type' => 'fixed', 'default_value' => 0, 'is_taxable' => true, 'is_pro_rata' => false, 'requires_consent' => false, 'sort_order' => 50],
            ['code' => 'MEAL', 'name' => 'Meal / Lunch Allowance', 'category' => 'earning', 'calculation_type' => 'fixed', 'default_value' => 180, 'is_taxable' => true, 'is_pro_rata' => false, 'requires_consent' => false, 'sort_order' => 60],
            ['code' => 'TOOL_ALLOWANCE', 'name' => 'Tool Allowance (Own Tools)', 'category' => 'earning', 'calculation_type' => 'fixed', 'default_value' => 150, 'is_taxable' => true, 'is_pro_rata' => false, 'requires_consent' => false, 'sort_order' => 62],
            ['code' => 'MACHINE_ALLOWANCE', 'name' => 'Machine Allowance (Own Sewing Machine)', 'category' => 'earning', 'calculation_type' => 'fixed', 'default_value' => 150, 'is_taxable' => true, 'is_pro_rata' => false, 'requires_consent' => false, 'sort_order' => 64],
            ['code' => 'UPSET_ALLOWANCE', 'name' => 'Upset / Transfer Allowance (1 Month)', 'category' => 'earning', 'calculation_type' => 'percentage_basic', 'default_value' => 100, 'is_taxable' => true, 'is_pro_rata' => false, 'requires_consent' => false, 'sort_order' => 66],
            ['code' => 'AIRTIME', 'name' => 'Airtime & Data Allowance', 'category' => 'earning', 'calculation_type' => 'fixed', 'default_value' => 300, 'is_taxable' => true, 'is_pro_rata' => false, 'requires_consent' => false, 'sort_order' => 70],
            ['code' => 'PER_DIEM', 'name' => 'Subsistence Allowance (Local)', 'category' => 'earning', 'calculation_type' => 'rate_x_qty', 'default_value' => 390, 'is_taxable' => false, 'is_pro_rata' => false, 'requires_consent' => false, 'sort_order' => 80],
            ['code' => 'SUBSISTENCE_FOREIGN', 'name' => 'Subsistence Allowance (Foreign USD)', 'category' => 'earning', 'calculation_type' => 'rate_x_qty', 'default_value' => 25, 'is_taxable' => false, 'is_pro_rata' => false, 'requires_consent' => false, 'sort_order' => 82],
            ['code' => 'FUEL_REIMB', 'name' => 'Fuel / Mileage Reimbursement', 'category' => 'earning', 'calculation_type' => 'fixed', 'default_value' => 0, 'is_taxable' => false, 'is_pro_rata' => false, 'requires_consent' => false, 'sort_order' => 90],
            ['code' => 'LEAVE_ENCASH', 'name' => 'Leave Days Commutation', 'category' => 'earning', 'calculation_type' => 'rate_x_qty', 'default_value' => 0, 'is_taxable' => true, 'is_pro_rata' => false, 'requires_consent' => false, 'sort_order' => 100],
            ['code' => 'BACK_PAY', 'name' => 'Arrears / Back Pay', 'category' => 'earning', 'calculation_type' => 'fixed', 'default_value' => 0, 'is_taxable' => true, 'is_pro_rata' => false, 'requires_consent' => false, 'sort_order' => 110],

            // Deductions (ECA s.68)
            ['code' => 'SALARY_ADVANCE', 'name' => 'Salary Advance Recovery', 'category' => 'deduction', 'calculation_type' => 'fixed', 'default_value' => 0, 'is_taxable' => false, 'is_pro_rata' => false, 'requires_consent' => true, 'sort_order' => 210],
            ['code' => 'STAFF_LOAN', 'name' => 'Staff Loan Repayment', 'category' => 'deduction', 'calculation_type' => 'fixed', 'default_value' => 0, 'is_taxable' => false, 'is_pro_rata' => false, 'requires_consent' => true, 'sort_order' => 220],
            ['code' => 'SACCOS', 'name' => 'Staff Savings / Co-op (SACCOS)', 'category' => 'deduction', 'calculation_type' => 'fixed', 'default_value' => 0, 'is_taxable' => false, 'is_pro_rata' => false, 'requires_consent' => true, 'sort_order' => 230],
            ['code' => 'UNION_DUES', 'name' => 'Trade Union Dues', 'category' => 'deduction', 'calculation_type' => 'percentage_basic', 'default_value' => 2, 'is_taxable' => false, 'is_pro_rata' => false, 'requires_consent' => true, 'sort_order' => 240],
            ['code' => 'MEDICAL_AID', 'name' => 'Private Medical Aid', 'category' => 'deduction', 'calculation_type' => 'fixed', 'default_value' => 0, 'is_taxable' => false, 'is_pro_rata' => false, 'requires_consent' => true, 'sort_order' => 250],
            ['code' => 'FUNERAL_SCHEME', 'name' => 'Funeral / Welfare Scheme', 'category' => 'deduction', 'calculation_type' => 'fixed', 'default_value' => 150, 'is_taxable' => false, 'is_pro_rata' => false, 'requires_consent' => true, 'sort_order' => 260],
            ['code' => 'LOSS_RECOVERY', 'name' => 'Loss / Damage Recovery', 'category' => 'deduction', 'calculation_type' => 'fixed', 'default_value' => 0, 'is_taxable' => false, 'is_pro_rata' => false, 'requires_consent' => true, 'sort_order' => 270],
        ];
    }

    /**
     * Gives the current employer the default catalog the first time it is needed,
     * and backfills newly added statutory components without overwriting existing ones.
     */
    public static function ensureDefaultsSeeded(): void
    {
        if (! \App\Support\Tenant::id()) {
            return;
        }

        $existingCodes = static::query()->pluck('code')->all();
        if (empty($existingCodes)) {
            foreach (static::defaultCatalog() as $item) {
                static::updateOrCreate(['code' => $item['code']], $item);
            }

            return;
        }

        foreach (static::defaultCatalog() as $item) {
            if (! in_array($item['code'], $existingCodes, true)) {
                static::firstOrCreate(['code' => $item['code']], $item);
            }
        }
    }
}
