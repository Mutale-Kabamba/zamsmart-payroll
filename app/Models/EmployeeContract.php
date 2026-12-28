<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmployeeContract extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'basic_salary' => 'float',
            'housing_allowance' => 'float',
            'transport_allowance' => 'float',
            'other_taxable_allowances' => 'float',
            'non_taxable_allowances' => 'float',
            'recurring_earnings' => 'array',
            'gratuity_rate' => 'float',
            'leave_accrual_rate' => 'float',
            'leave_daily_divisor' => 'integer',
            'recurring_deductions' => 'array',
            'start_date' => 'date',
            'end_date' => 'date',
            'is_active' => 'boolean',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public const CURRENCIES = ['ZMW' => 'Kwacha (ZMW)', 'USD' => 'US dollars (USD)'];

    /** Money fields in a recurring line that are amounts in the contract's currency (percentages are not). */
    private const MONEY_LINE_TYPES = ['fixed', 'rate_x_qty'];

    public function isForeign(): bool
    {
        return ($this->currency ?? 'ZMW') !== 'ZMW';
    }

    /**
     * The contract in kwacha for payroll: a USD contract's amounts converted at the run's rate.
     * Returns an unsaved copy; never save it. Kwacha contracts are returned as they are.
     */
    public function forRun(PayrollRun $run): self
    {
        if (! $this->isForeign()) {
            return $this;
        }
        $rate = (float) $run->exchange_rate;
        if ($rate <= 0) {
            throw new \RuntimeException("Enter the {$this->currency} exchange rate for {$run->period} before calculating {$this->currency} contracts.");
        }

        return $this->converted($rate);
    }

    /** Copy with every money amount multiplied by $factor (use 1 / rate to convert back). */
    public function converted(float $factor): self
    {
        $copy = $this->replicate();
        foreach (['basic_salary', 'housing_allowance', 'transport_allowance', 'other_taxable_allowances', 'non_taxable_allowances'] as $field) {
            $copy->{$field} = round((float) $this->{$field} * $factor, 2);
        }
        foreach (['recurring_earnings', 'recurring_deductions'] as $field) {
            $copy->{$field} = self::convertLines($this->{$field} ?? [], $factor);
        }
        $copy->currency = $factor === 1.0 ? $this->currency : 'ZMW';

        return $copy;
    }

    /** @param array<int, array<string, mixed>> $lines */
    public static function convertLines(array $lines, float $factor): array
    {
        return array_map(function (array $line) use ($factor) {
            if (in_array($line['calculation_type'] ?? 'fixed', self::MONEY_LINE_TYPES, true)) {
                $line['rate'] = round((float) ($line['rate'] ?? 0) * $factor, 2);
                if (isset($line['amount'])) {
                    $line['amount'] = round((float) $line['amount'] * $factor, 2);
                }
            }

            return $line;
        }, $lines);
    }
}
