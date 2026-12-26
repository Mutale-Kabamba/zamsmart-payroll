<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * One item going through its approval chain. `steps` is the chain as it stood when the item
 * was submitted: [{label, approver, user_ids, min_amount, skipped?}], numbered from 1.
 */
class ApprovalRequest extends Model
{
    use BelongsToCompany;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['steps' => 'array', 'amount' => 'float', 'current_step' => 'integer', 'block_self_approval' => 'boolean'];
    }

    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    public function actions(): HasMany
    {
        return $this->hasMany(ApprovalAction::class)->orderBy('id');
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function aboutEmployee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'about_employee_id');
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    /** @return array{label: string, approver: string, user_ids: array<int,int>, min_amount: ?float, skipped?: bool}|null */
    public function currentStep(): ?array
    {
        return $this->steps[$this->current_step - 1] ?? null;
    }

    public function stepCount(): int
    {
        return count($this->steps);
    }
}
