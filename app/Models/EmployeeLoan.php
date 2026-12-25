<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A salary advance or staff loan recovered in monthly instalments through payroll. */
class EmployeeLoan extends Model
{
    use BelongsToCompany;

    public const TYPES = ['salary_advance' => 'Salary advance', 'staff_loan' => 'Staff loan'];

    public const STATUSES = ['pending' => 'Awaiting approval', 'active' => 'Repaying', 'settled' => 'Settled', 'rejected' => 'Declined', 'cancelled' => 'Cancelled'];

    /** Payslip line code that ties a payroll deduction to this loan, e.g. LOAN#12. */
    public const LINE_PREFIX = 'LOAN#';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'principal' => 'float',
            'instalment' => 'float',
            'balance' => 'float',
            'consent_signed' => 'boolean',
            'approved_at' => 'datetime',
            'settled_at' => 'datetime',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function repayments(): HasMany
    {
        return $this->hasMany(LoanRepayment::class)->latest('id');
    }

    public function lineCode(): string
    {
        return self::LINE_PREFIX.$this->id;
    }

    public static function idFromLineCode(?string $code): ?int
    {
        return $code && preg_match('/^LOAN#(\d+)$/', strtoupper($code), $m) ? (int) $m[1] : null;
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? ucfirst(str_replace('_', ' ', $this->type));
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst($this->status);
    }

    public function statusClasses(): string
    {
        return match ($this->status) {
            'pending' => 'bg-amber-100 text-amber-800',
            'active' => 'bg-teal-100 text-teal-800',
            'settled' => 'bg-emerald-100 text-emerald-700',
            default => 'bg-slate-100 text-slate-600',
        };
    }

    /** Months left at the current instalment. */
    public function monthsRemaining(): int
    {
        return $this->instalment > 0 ? (int) ceil($this->balance / $this->instalment) : 0;
    }

    public function repaidAmount(): float
    {
        return round($this->principal - $this->balance, 2);
    }
}
