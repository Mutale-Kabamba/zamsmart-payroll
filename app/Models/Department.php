<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;

/** Organization-level departments used across employee records and onboarding. */
class Department extends Model
{
    use BelongsToCompany;

    /** Standard common departments offered for one-click org setup. */
    public const STANDARDS = [
        'Executive & Management' => 'EXEC',
        'Human Resources' => 'HR',
        'Finance & Accounting' => 'FIN',
        'Operations' => 'OPS',
        'Sales & Marketing' => 'SALES',
        'Information Technology' => 'IT',
        'Procurement & Supply Chain' => 'PROC',
        'Administration' => 'ADMIN',
        'Customer Service' => 'CS',
        'Legal & Compliance' => 'LEGAL',
        'Engineering & Technical' => 'ENG',
        'Production & Manufacturing' => 'PROD',
        'Logistics & Transport' => 'LOG',
        'Health, Safety & Environment' => 'HSE',
        'Security' => 'SEC',
    ];

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    /**
     * Returns active department names for the current company.
     * Falls back to standard presets if the org has not configured any yet.
     *
     * @return array<int, string>
     */
    public static function namesForActiveCompany(): array
    {
        $names = static::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->pluck('name')
            ->all();

        return $names ?: array_keys(self::STANDARDS);
    }

    /** Auto-register a custom department name for the active company when typed inline. */
    public static function ensureExists(?string $name): void
    {
        $trimmed = trim((string) $name);
        if ($trimmed === '') {
            return;
        }

        $exists = static::query()
            ->whereRaw('LOWER(name) = ?', [mb_strtolower($trimmed)])
            ->exists();

        if (! $exists) {
            static::create([
                'name' => mb_substr($trimmed, 0, 100),
                'code' => self::STANDARDS[$trimmed] ?? null,
                'is_active' => true,
            ]);
        }
    }
}
