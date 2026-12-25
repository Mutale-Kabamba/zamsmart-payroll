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

    /** Off-cycle runs pay only the lines added to them; PAYE and NAPSA are worked out on the month to date. */
    public const RUN_TYPES = [
        'regular' => 'Regular payroll',
        'supplementary' => 'Supplementary (arrears / corrections)',
        'bonus' => 'Bonus',
        'final_settlement' => 'Final settlement',
    ];

    protected function casts(): array
    {
        return [
            'pay_date' => 'date',
            'exchange_rate' => 'float',
            'leave_accrued_days' => 'float',
            'approved_at' => 'datetime',
            'last_edited_at' => 'datetime',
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

    public function revisions(): HasMany
    {
        return $this->hasMany(PayrollRunRevision::class)->orderByDesc('revision');
    }

    public function isOffCycle(): bool
    {
        return $this->run_type !== 'regular';
    }

    public function typeLabel(): string
    {
        return self::RUN_TYPES[$this->run_type] ?? ucfirst((string) $this->run_type);
    }

    /** "2026-12" or "2026-12 · Bonus #1" */
    public function displayName(): string
    {
        if (! $this->isOffCycle()) {
            return $this->period;
        }

        return $this->period.' · '.($this->label ?: (self::RUN_TYPES[$this->run_type] ?? 'Off-cycle')).' #'.$this->sequence;
    }

    public function isLocked(): bool
    {
        return in_array($this->status, ['approved', 'paid'], true);
    }

    /** The user who created the draft run. */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** The user who last changed a payslip on the run (used for maker-checker approval). */
    public function lastEditor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'last_edited_by');
    }
}
