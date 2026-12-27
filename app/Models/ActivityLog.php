<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** "Who changed what" in the Super Admin console. */
class ActivityLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'company_profile_id', 'area', 'description', 'url'];

    public const AREAS = [
        'pages' => 'Pages',
        'legal' => 'Legal',
        'settings' => 'Settings',
        'faqs' => 'FAQs',
        'publications' => 'Publications',
        'inquiries' => 'Enquiries',
        'employers' => 'Employers',
        'rules' => 'Statutory rules',
        'payroll' => 'Payroll',
        'team' => 'Team',
        'people' => 'People',
        'loans' => 'Loans',
        'banking' => 'Bank changes',
        'approvals' => 'Approvals',
        'billing' => 'Billing',
        'security' => 'Security',
        'email' => 'Email senders',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function record(string $area, string $description, ?string $url = null): void
    {
        // Employer staff actions belong to their employer; Super Admin actions stay platform-wide (null).
        $user = auth()->user();
        $companyId = $user && ! $user->isSuperAdmin() ? \App\Support\Tenant::id() : null;

        rescue(fn () => static::create([
            'user_id' => $user?->id,
            'company_profile_id' => $companyId,
            'area' => $area,
            'description' => mb_substr($description, 0, 300),
            'url' => $url,
        ]), report: false);
    }

    /** Platform (ZamSmart console) entries only — never an employer's own activity. */
    public function scopePlatform($query)
    {
        return $query->whereNull('company_profile_id');
    }

    public function areaLabel(): string
    {
        return self::AREAS[$this->area] ?? ucfirst($this->area);
    }
}
