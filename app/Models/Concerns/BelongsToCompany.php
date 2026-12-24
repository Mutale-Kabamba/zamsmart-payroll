<?php

namespace App\Models\Concerns;

use App\Models\CompanyProfile;
use App\Support\Tenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * Makes a model belong to one employer and keeps every query limited to the
 * current employer (see App\Support\Tenant). Super admins see no rows at all.
 */
trait BelongsToCompany
{
    public static function bootBelongsToCompany(): void
    {
        static::addGlobalScope('company', function (Builder $query) {
            [$mode, $companyId] = Tenant::scope();
            $column = $query->getModel()->qualifyColumn('company_profile_id');

            match ($mode) {
                Tenant::MODE_COMPANY => $query->where($column, $companyId),
                Tenant::MODE_NONE => $query->whereRaw('1 = 0'),
                default => null,
            };
        });

        static::creating(function ($model) {
            if (! $model->company_profile_id) {
                $model->company_profile_id = Tenant::id();
            }

            if (! $model->company_profile_id) {
                throw new LogicException(static::class.' must belong to an employer: no tenant is active.');
            }
        });
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(CompanyProfile::class, 'company_profile_id');
    }
}
