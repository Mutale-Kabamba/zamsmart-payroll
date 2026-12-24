<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PayrollItem extends Model
{
    use BelongsToCompany;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'basic_salary' => 'float',
            'pro_rata_factor' => 'float',
            'working_days_in_month' => 'integer',
            'unpaid_leave_days' => 'float',
            'overtime_normal_hours' => 'float',
            'overtime_holiday_hours' => 'float',
            'overtime_pay' => 'float',
            'housing_allowance' => 'float',
            'transport_allowance' => 'float',
            'other_taxable_allowances' => 'float',
            'non_taxable_allowances' => 'float',
            'bonus' => 'float',
            'gross_pay' => 'float',
            'taxable_pay' => 'float',
            'paye' => 'float',
            'napsa_employee' => 'float',
            'napsa_employer' => 'float',
            'nhima_employee' => 'float',
            'nhima_employer' => 'float',
            'sdl_employer' => 'float',
            'wcfcb_employer' => 'float',
            'gratuity_accrual' => 'float',
            'voluntary_deductions' => 'array',
            'voluntary_deductions_total' => 'float',
            'total_deductions' => 'float',
            'net_pay' => 'float',
            'snapshot' => 'array',
        ];
    }

    public function payrollRun(): BelongsTo
    {
        return $this->belongsTo(PayrollRun::class);
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function deliveries(): HasMany
    {
        return $this->hasMany(PayslipDelivery::class);
    }

    public function lines(): HasMany
    {
        return $this->hasMany(PayrollItemLine::class)->orderBy('id');
    }

    public function earningLines(): HasMany
    {
        return $this->hasMany(PayrollItemLine::class)->where('category', 'earning')->orderBy('id');
    }

    public function deductionLines(): HasMany
    {
        return $this->hasMany(PayrollItemLine::class)->where('category', 'deduction')->orderBy('id');
    }
}
