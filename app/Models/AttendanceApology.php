<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AttendanceApology extends Model
{
    use BelongsToCompany;

    public const TYPES = [
        'late' => 'Running late',
        'sick' => 'Unwell / sick',
        'absent' => 'Unable to attend',
        'remote' => 'Working offsite / remote',
        'other' => 'Other excuse',
    ];

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'work_date' => 'date',
            'decided_at' => 'datetime',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? ucfirst($this->type);
    }
}
