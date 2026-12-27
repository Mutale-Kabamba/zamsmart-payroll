<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Employee extends Model
{
    use BelongsToCompany;

    public const NAPSA_EXEMPTION_CATEGORIES = [
        'pspf_pre_2000' => 'PSPF — Public Service Pensions Fund (pre-Feb 2000)',
        'lasf_pre_2000' => 'LASF — Local Authorities Superannuation Fund (pre-Feb 2000)',
        'defence_forces' => 'Defence Force / Exempted Uniformed Service',
        'statutory_body' => 'Statutory Body Exemption Order',
        'diplomatic_staff' => 'Accredited Diplomatic / Mission Staff',
        'formal_exemption_order' => 'Other Formal NAPSA Exemption Order',
    ];

    public const PRE_2000_EXEMPTION_CATEGORIES = ['pspf_pre_2000', 'lasf_pre_2000'];

    public const NAPSA_CUTOFF_DATE = '2000-02-01';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'hire_date' => 'date',
            'termination_date' => 'date',
            'annual_leave_balance' => 'float',
            'schedule_offset' => 'integer',
            'bypass_geofence' => 'boolean',
            'is_wage_exempt' => 'boolean',
            'is_security_guard' => 'boolean',
            'uses_own_tools' => 'boolean',
            'uses_own_machine' => 'boolean',
            'napsa_exempt' => 'boolean',
            'napsa_exemption_scheme_joined_at' => 'date',
            'napsa_exemption_verified_at' => 'datetime',
            'custom_fields' => 'array',
        ];
    }

    public function napsaExemptionDocument(): BelongsTo
    {
        return $this->belongsTo(EmployeeDocument::class, 'napsa_exemption_document_id');
    }

    public function napsaExemptionLabel(): ?string
    {
        if (! $this->napsa_exempt) {
            return null;
        }

        return self::NAPSA_EXEMPTION_CATEGORIES[$this->napsa_exemption_category] ?? 'Formal NAPSA Exemption';
    }

    public function getFullNameAttribute(): string
    {
        return trim("{$this->first_name} {$this->last_name}");
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function contracts(): HasMany
    {
        return $this->hasMany(EmployeeContract::class);
    }

    public function workSchedule(): BelongsTo
    {
        return $this->belongsTo(WorkSchedule::class);
    }

    /** Their line manager (approves their requests when the employer's approval chain says so). */
    public function reportsTo(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'reports_to_employee_id');
    }

    public function directReports(): HasMany
    {
        return $this->hasMany(Employee::class, 'reports_to_employee_id');
    }

    /** True when choosing $manager as this employee's line manager would make a loop (or is themselves). */
    public function wouldLoopWith(?Employee $manager): bool
    {
        for ($seen = 0, $m = $manager; $m && $seen < 50; $seen++, $m = $m->reportsTo) {
            if ($m->id === $this->id) {
                return true;
            }
        }

        return false;
    }

    /** Their own work schedule, else the company default; null when the employer has not set one up. */
    public function schedule(): ?WorkSchedule
    {
        $own = $this->workSchedule;

        return $own && $own->is_active ? $own : WorkSchedule::companyDefault();
    }

    public function activeContract(): HasOne
    {
        return $this->hasOne(EmployeeContract::class)->where('is_active', true)->latestOfMany('start_date');
    }

    public function payrollItems(): HasMany
    {
        return $this->hasMany(PayrollItem::class);
    }

    public function leaveRequests(): HasMany
    {
        return $this->hasMany(LeaveRequest::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(EmployeeDocument::class)->latest();
    }

    public function benefitEnrollments(): HasMany
    {
        return $this->hasMany(EmployeeBenefitEnrollment::class)->with('scheme');
    }

    /**
     * Next free staff number for the current employer, e.g. EMP-005.
     *
     * Uses the employer's prefix and starting number from Settings when set; otherwise follows the
     * pattern of existing staff numbers (prefix + zero-padded number), defaulting to EMP-001.
     */
    public static function nextStaffNo(): string
    {
        $company = \App\Support\Tenant::company();
        $existing = static::query()->pluck('staff_no')->filter()->values();

        $prefix = $company?->staff_no_prefix;
        if ($prefix === null || $prefix === '') {
            $latest = static::query()->whereNotNull('staff_no')->latest('id')->value('staff_no');
            $prefix = $latest && preg_match('/^(.*?)(\d+)$/', $latest, $m) ? $m[1] : 'EMP-';
        }

        $width = 3;
        $highest = 0;
        foreach ($existing as $staffNo) {
            if (str_starts_with($staffNo, $prefix) && preg_match('/^\d+$/', $digits = substr($staffNo, strlen($prefix)))) {
                $highest = max($highest, (int) $digits);
                $width = max($width, strlen($digits));
            }
        }

        $next = max($highest + 1, (int) ($company?->staff_no_next ?? 1));
        do {
            $candidate = $prefix.str_pad((string) $next++, $width, '0', STR_PAD_LEFT);
        } while ($existing->contains($candidate));

        return $candidate;
    }
}
