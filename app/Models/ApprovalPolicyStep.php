<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One level of an approval chain: who approves, and (optionally) only above an amount. */
class ApprovalPolicyStep extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['approver_user_ids' => 'array', 'min_amount' => 'float', 'position' => 'integer'];
    }

    public function policy(): BelongsTo
    {
        return $this->belongsTo(ApprovalPolicy::class, 'approval_policy_id');
    }
}
