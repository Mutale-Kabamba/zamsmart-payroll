<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;

class ShiftTemplate extends Model
{
    use BelongsToCompany;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['break_minutes' => 'integer', 'is_night' => 'boolean', 'is_half_day' => 'boolean', 'is_active' => 'boolean'];
    }

    public function crossesMidnight(): bool
    {
        return $this->end_time <= $this->start_time;
    }

    /** Paid hours in the shift (length minus break). */
    public function paidHours(): float
    {
        [$sh, $sm] = array_map('intval', explode(':', $this->start_time));
        [$eh, $em] = array_map('intval', explode(':', $this->end_time));
        $minutes = ($eh * 60 + $em) - ($sh * 60 + $sm);
        if ($minutes <= 0) {
            $minutes += 24 * 60;
        }

        return round(max(0, $minutes - $this->break_minutes) / 60, 2);
    }

    /** @return array{0: Carbon, 1: Carbon} */
    public function windowOn(CarbonInterface $date): array
    {
        $tz = config('attendance.timezone');
        $start = Carbon::parse($date->toDateString().' '.$this->start_time, $tz);
        $end = Carbon::parse($date->toDateString().' '.$this->end_time, $tz);
        if ($this->crossesMidnight()) {
            $end->addDay();
        }

        return [$start, $end];
    }

    public function timesLabel(): string
    {
        return "{$this->start_time}–{$this->end_time}";
    }
}
