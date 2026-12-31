<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DisciplinaryRecord extends Model
{
    use BelongsToCompany;

    public const ACTION_TYPES = [
        'verbal_warning' => 'Verbal Warning',
        'written_warning' => 'Written Warning',
        'final_warning' => 'Final Written Warning',
        'suspension' => 'Suspension',
        'hearing' => 'Disciplinary Hearing',
        'other' => 'Other Note',
    ];

    public const STATUSES = [
        'open' => 'Open',
        'resolved' => 'Resolved',
        'appealed' => 'Appealed',
    ];

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'incident_date' => 'date',
            'unpaid_suspension_days' => 'integer',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function actionLabel(): string
    {
        return self::ACTION_TYPES[$this->action_type] ?? ucfirst(str_replace('_', ' ', (string) $this->action_type));
    }
}
