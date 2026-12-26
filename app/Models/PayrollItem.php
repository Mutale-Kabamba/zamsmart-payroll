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

    /** No 0/O, 1/I/L, so a code read off paper is typed correctly. */
    private const CODE_ALPHABET = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

    public static function newVerificationCode(): string
    {
        do {
            $code = '';
            for ($i = 0; $i < 12; $i++) {
                $code .= self::CODE_ALPHABET[random_int(0, strlen(self::CODE_ALPHABET) - 1)];
            }
        } while (static::withoutGlobalScopes()->where('verification_code', $code)->exists());

        return $code;
    }

    /** Accepts what people type: lower case, spaces or dashes. */
    public static function normalizeVerificationCode(string $input): string
    {
        return substr(preg_replace('/[^A-Z0-9]/', '', strtoupper($input)), 0, 16);
    }

    /** ABCD-EFGH-JKMN for printing. */
    public function formattedVerificationCode(): ?string
    {
        return $this->verification_code ? implode('-', str_split($this->verification_code, 4)) : null;
    }

    protected function casts(): array
    {
        return [
            'basic_salary' => 'float',
            'pro_rata_factor' => 'float',
            'working_days_in_month' => 'float',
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
            'napsa_insurable' => 'float',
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

    public function benefits(): HasMany
    {
        return $this->hasMany(PayrollItemBenefit::class);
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
