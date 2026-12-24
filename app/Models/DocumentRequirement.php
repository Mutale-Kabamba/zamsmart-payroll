<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DocumentRequirement extends Model
{
    use BelongsToCompany;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'is_required' => 'boolean',
            'has_expiry' => 'boolean',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function employeeDocuments(): HasMany
    {
        return $this->hasMany(EmployeeDocument::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderBy('sort_order')->orderBy('name');
    }

    /**
     * Default Zambian HR & Payroll onboarding document checklist.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function defaultCatalog(): array
    {
        return [
            ['code' => 'NRC_COPY', 'name' => 'National Registration Card (NRC)', 'description' => 'Upload a clear PDF or photo showing both front and back of your NRC.', 'is_required' => true, 'has_expiry' => false, 'sort_order' => 10],
            ['code' => 'ZRA_TPIN', 'name' => 'ZRA TPIN Certificate', 'description' => 'Upload your official ZRA Taxpayer Identification Number certificate for PAYE returns.', 'is_required' => true, 'has_expiry' => false, 'sort_order' => 20],
            ['code' => 'NAPSA_CARD', 'name' => 'NAPSA Social Security Card', 'description' => 'Upload your NAPSA membership card or SSN confirmation slip.', 'is_required' => true, 'has_expiry' => false, 'sort_order' => 30],
            ['code' => 'NHIMA_CARD', 'name' => 'NHIMA Membership Card', 'description' => 'Upload your National Health Insurance Management Authority (NHIMA) card or registration slip.', 'is_required' => true, 'has_expiry' => false, 'sort_order' => 40],
            ['code' => 'SIGNED_CONTRACT', 'name' => 'Signed Employment Contract', 'description' => 'Upload your countersigned copy of the employment contract.', 'is_required' => true, 'has_expiry' => false, 'sort_order' => 50],
            ['code' => 'BANK_CONFIRMATION', 'name' => 'Bank / Mobile Money Account Details', 'description' => 'Upload a bank confirmation letter or statement header showing your account number for salary disbursement.', 'is_required' => true, 'has_expiry' => false, 'sort_order' => 60],
            ['code' => 'ECA_S68_CONSENT', 'name' => 'ECA s.68 Voluntary Deduction Consent', 'description' => 'Signed written consent authorizing non-statutory deductions (loans, advances, co-op).', 'is_required' => false, 'has_expiry' => false, 'sort_order' => 70],
            ['code' => 'ACADEMIC_CERTS', 'name' => 'Academic & Professional Certificates', 'description' => 'Upload copies of relevant degrees, diplomas, or professional practicing certificates.', 'is_required' => false, 'has_expiry' => false, 'sort_order' => 80],
            ['code' => 'WORK_PERMIT', 'name' => 'Work Permit / Driving Licence', 'description' => 'Upload a valid copy and enter the expiry date so HR can track renewals.', 'is_required' => false, 'has_expiry' => true, 'sort_order' => 90],
        ];
    }

    /**
     * Gives the current employer the default catalog the first time it is needed.
     */
    public static function ensureDefaultsSeeded(): void
    {
        if (! \App\Support\Tenant::id() || static::query()->exists()) {
            return;
        }

        foreach (static::defaultCatalog() as $item) {
            static::updateOrCreate(['code' => $item['code']], $item);
        }
    }
}
