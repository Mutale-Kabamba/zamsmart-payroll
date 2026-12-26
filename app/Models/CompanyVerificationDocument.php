<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A document an employer submitted for verification (PACRA / ZRA TPIN certificate).
 * Visible to the employer's admins and to the super admin; it is registration
 * evidence, not employer operational data.
 */
class CompanyVerificationDocument extends Model
{
    public const TYPES = [
        'pacra_certificate' => 'PACRA Certificate of Incorporation / Registration',
        'tpin_certificate' => 'ZRA TPIN Certificate',
        'napsa_certificate' => 'NAPSA Employer Registration Certificate',
        'nhima_certificate' => 'NHIMA Employer Registration Certificate',
        'other' => 'Other supporting document',
    ];

    protected $guarded = [];

    public function company(): BelongsTo
    {
        return $this->belongsTo(CompanyProfile::class, 'company_profile_id');
    }

    public function label(): string
    {
        return self::TYPES[$this->type] ?? ucfirst(str_replace('_', ' ', $this->type));
    }
}
