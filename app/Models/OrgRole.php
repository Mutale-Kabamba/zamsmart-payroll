<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Organization-scoped role with granular permissions. Every org automatically gets
 * the 5 built-in roles (Admin, HR Manager, Payroll / Finance, Approver, Viewer) and
 * can clone/customize them into org-specific roles on all plans.
 */
class OrgRole extends Model
{
    use BelongsToCompany;

    public const PERMISSION_GROUPS = [
        'People & Documents' => [
            'employees.view' => 'View employees',
            'employees.manage' => 'Add, edit & archive employees',
            'contracts.manage' => 'Manage contracts & salaries',
            'documents.manage' => 'Manage employee documents',
        ],
        'Time & Leave' => [
            'leave.view' => 'View leave requests & balances',
            'leave.approve' => 'Approve or reject leave',
            'attendance.manage' => 'Manage attendance & shifts',
        ],
        'Payroll & Adjustments' => [
            'payroll.view' => 'View payroll runs & payslips',
            'payroll.prepare' => 'Create & prepare draft payroll',
            'payroll.adjust' => 'Use pay adjustments wizard',
            'payroll.approve' => 'Approve & lock payroll runs',
            'payroll.export' => 'Export statutory returns & bank batches',
        ],
        'Finance & Risk' => [
            'loans.manage' => 'Prepare loans & advances',
            'loans.approve' => 'Approve loans & advances',
            'bank_changes.approve' => 'Approve bank detail changes',
            'contractors.manage' => 'Manage contractors & payments',
            'contractors.approve' => 'Approve contractor payments',
        ],
        'Reports & Audit' => [
            'reports.view' => 'View reports & summaries',
            'audit.view' => 'View audit logs',
        ],
        'Organization' => [
            'settings.manage' => 'Manage company settings & branding',
            'team.manage' => 'Manage team members & roles',
            'approvals.manage' => 'Configure workflow & approval chains',
        ],
    ];

    /** @var array<string, array{name: string, description: string, permissions: array<int, string>}> */
    public const BUILT_IN_DEFAULTS = [
        'admin' => [
            'name' => 'Admin (Director / MD)',
            'description' => 'Full organization access, settings, team, roles, and final approvals.',
            'permissions' => ['*'],
        ],
        'hr_manager' => [
            'name' => 'HR Manager',
            'description' => 'Manages employees, contracts, documents, leave, and attendance.',
            'permissions' => [
                'employees.view', 'employees.manage', 'contracts.manage', 'documents.manage',
                'leave.view', 'leave.approve', 'attendance.manage',
                'loans.manage', 'reports.view',
            ],
        ],
        'payroll_officer' => [
            'name' => 'Payroll / Finance Officer',
            'description' => 'Prepares payroll runs, pay adjustments, loans, contractors, and statutory returns.',
            'permissions' => [
                'employees.view', 'contracts.manage', 'leave.view',
                'payroll.view', 'payroll.prepare', 'payroll.adjust', 'payroll.export',
                'loans.manage', 'contractors.manage', 'reports.view',
            ],
        ],
        'approver' => [
            'name' => 'Approver / Executive',
            'description' => 'Reviews reports and acts on assigned Check / Approve workflow steps.',
            'permissions' => [
                'employees.view', 'leave.view', 'leave.approve',
                'payroll.view', 'payroll.approve', 'loans.approve',
                'bank_changes.approve', 'contractors.approve',
                'reports.view', 'audit.view',
            ],
        ],
        'viewer' => [
            'name' => 'Viewer / Auditor (Read-only)',
            'description' => 'Read-only access to payroll, employees, reports, and audit logs.',
            'permissions' => [
                'employees.view', 'leave.view', 'payroll.view', 'reports.view', 'audit.view',
            ],
        ],
    ];

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'permissions' => 'array',
            'is_system' => 'boolean',
        ];
    }

    /** @return array<int, string> */
    public static function allPermissionKeys(): array
    {
        $keys = [];
        foreach (self::PERMISSION_GROUPS as $group) {
            array_push($keys, ...array_keys($group));
        }

        return $keys;
    }

    public function hasPermission(string $permission): bool
    {
        $perms = $this->permissions ?? [];

        return in_array('*', $perms, true) || in_array($permission, $perms, true);
    }

    /** Ensure the 5 built-in roles exist for a company and return all its roles. */
    public static function ensureDefaultsFor(CompanyProfile $company): Collection
    {
        foreach (self::BUILT_IN_DEFAULTS as $slug => $meta) {
            self::withoutGlobalScopes()->firstOrCreate(
                ['company_profile_id' => $company->id, 'slug' => $slug],
                [
                    'name' => $meta['name'],
                    'description' => $meta['description'],
                    'permissions' => $meta['permissions'],
                    'is_system' => true,
                ]
            );
        }

        return self::withoutGlobalScopes()
            ->where('company_profile_id', $company->id)
            ->orderByDesc('is_system')
            ->orderBy('name')
            ->get();
    }

    public static function makeUniqueSlug(int $companyId, string $name): string
    {
        $base = Str::slug($name) ?: 'custom-role';
        $slug = $base;
        $i = 2;

        while (self::withoutGlobalScopes()->where('company_profile_id', $companyId)->where('slug', $slug)->exists()) {
            $slug = "{$base}-{$i}";
            $i++;
        }

        return $slug;
    }
}
