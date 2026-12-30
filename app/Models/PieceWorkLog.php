<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PieceWorkLog extends Model
{
    use BelongsToCompany;

    public const STATUSES = [
        'pending' => 'Pending approval',
        'approved' => 'Approved',
        'paid' => 'Paid in payroll',
        'rejected' => 'Rejected',
    ];

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'work_date' => 'date',
            'quantity' => 'float',
            'rate_per_unit' => 'float',
            'hours_worked' => 'float',
            'total_amount' => 'float',
            'approved_at' => 'datetime',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function payrollRun(): BelongsTo
    {
        return $this->belongsTo(PayrollRun::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function effectiveHourlyRate(): ?float
    {
        if ($this->hours_worked <= 0) {
            return null;
        }

        return round($this->total_amount / $this->hours_worked, 2);
    }
}
