<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One back-office user's access to one employer. Deliberately not tenant-scoped: it links tenants. */
class CompanyMembership extends Model
{
    protected $table = 'company_user';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['deactivated_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(CompanyProfile::class, 'company_profile_id');
    }

    public function isActive(): bool
    {
        return $this->deactivated_at === null;
    }
}
