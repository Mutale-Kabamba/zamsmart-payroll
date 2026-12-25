<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AttendanceRecord extends Model
{
    use BelongsToCompany;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'work_date' => 'date',
            'clock_in_at' => 'datetime',
            'clock_out_at' => 'datetime',
            'scheduled_end_at' => 'datetime',
            'away_since_at' => 'datetime',
            'last_seen_at' => 'datetime',
            'last_within_geofence' => 'boolean',
            'break_minutes_deducted' => 'integer',
            'in_latitude' => 'float', 'in_longitude' => 'float',
            'out_latitude' => 'float', 'out_longitude' => 'float',
            'in_within_geofence' => 'boolean',
            'out_within_geofence' => 'boolean',
            'hours_worked' => 'float',
            'overtime_normal_hours' => 'float',
            'overtime_holiday_hours' => 'float',
            'is_night' => 'boolean',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(ShiftAssignment::class, 'shift_assignment_id');
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(WorkSite::class, 'work_site_id');
    }

    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'edited_by');
    }

    public function isOpen(): bool
    {
        return $this->clock_out_at === null;
    }

    /** Needs HR's eye: outside the site, no location, sent later from a phone without signal, auto-closed after leaving, or edited by hand. */
    public function isFlagged(): bool
    {
        return $this->in_within_geofence === false
            || $this->out_within_geofence === false
            || in_array($this->source, ['manual', 'offline', 'auto_geofence_out'], true);
    }

    /** Dates are stored as Y-m-d 00:00:00, so compare by date, never as raw strings. */
    public function scopeOnDates($query, $from, $to)
    {
        return $query->whereDate('work_date', '>=', $from)->whereDate('work_date', '<=', $to);
    }
}
