<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PayrollItemBenefit extends Model
{
    use BelongsToCompany;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'employee_amount' => 'float',
            'employer_amount' => 'float',
            'tax_deductible' => 'boolean',
            'consent_signed' => 'boolean',
        ];
    }

    public function payrollItem(): BelongsTo
    {
        return $this->belongsTo(PayrollItem::class);
    }

    public function scheme(): BelongsTo
    {
        return $this->belongsTo(BenefitScheme::class, 'benefit_scheme_id');
    }
}
