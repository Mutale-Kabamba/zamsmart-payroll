<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Support\Tenant;
use Illuminate\Database\Eloquent\Model;

class LeaveType extends Model
{
    use BelongsToCompany;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'days_per_year' => 'float',
            'is_paid' => 'boolean',
            'accrues' => 'boolean',
            'allow_negative' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public static function ensureDefaultsSeeded(): void
    {
        if (! Tenant::id() || static::query()->exists()) {
            return;
        }

        foreach (config('zambia.leave_types', []) as $type) {
            static::create($type);
        }
    }

    /** Active types for forms, defaults seeded on first use. */
    public static function forCompany()
    {
        static::ensureDefaultsSeeded();

        return static::query()->where('is_active', true)->orderBy('sort')->orderBy('name')->get();
    }

    public function hasLimit(): bool
    {
        return $this->accrues || $this->days_per_year !== null;
    }
}
