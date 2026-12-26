<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StatutoryRuleVersion extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'effective_from' => 'date',
            'effective_to' => 'date',
            'paye_bands' => 'array',
            'minimum_wages' => 'array',
            'minimum_wage_schedules' => 'array',
            'filing_due_days' => 'array',
            'napsa_employee_rate' => 'float',
            'napsa_employer_rate' => 'float',
            'napsa_insurable_ceiling' => 'float',
            'napsa_max_employee_contribution' => 'float',
            'nhima_employee_rate' => 'float',
            'nhima_employer_rate' => 'float',
            'sdl_rate' => 'float',
            'wht_rate' => 'float',
            'wht_rate_non_resident' => 'float',
            'overtime_normal_multiplier' => 'float',
            'overtime_holiday_multiplier' => 'float',
            'night_shift_multiplier' => 'float',
            'standard_monthly_hours' => 'float',
            'shop_standard_monthly_hours' => 'float',
            'annual_leave_days_per_month' => 'float',
            'is_active' => 'boolean',
        ];
    }

    /** @return array<string, array<string, array{label: string, monthly: float, hourly: ?float, note?: string}>> */
    public function wageSchedules(): array
    {
        return ! empty($this->minimum_wage_schedules)
            ? $this->minimum_wage_schedules
            : \App\Support\StatutoryWageSchedule::defaults();
    }

    public function standardHoursFor(?string $sector): float
    {
        return \App\Support\StatutoryWageSchedule::standardMonthlyHours($sector, $this);
    }

    public function payrollRuns(): HasMany
    {
        return $this->hasMany(PayrollRun::class);
    }

    public static function activeForDate(string $date): ?self
    {
        return self::query()
            ->where('is_active', true)
            ->whereDate('effective_from', '<=', $date)
            ->where(function ($q) use ($date) {
                $q->whereNull('effective_to')->orWhereDate('effective_to', '>=', $date);
            })
            ->orderByDesc('effective_from')
            ->first() ?? self::orderByDesc('effective_from')->first();
    }
}
