<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ShiftSwap extends Model
{
    use BelongsToCompany;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['decided_at' => 'datetime'];
    }

    public function requesterAssignment(): BelongsTo
    {
        return $this->belongsTo(ShiftAssignment::class, 'requester_assignment_id');
    }

    public function colleagueAssignment(): BelongsTo
    {
        return $this->belongsTo(ShiftAssignment::class, 'colleague_assignment_id');
    }

    public function colleague(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'colleague_id');
    }
}
