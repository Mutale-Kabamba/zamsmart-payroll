<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Support\LeaveCalendar;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

/**
 * How an employer (or one group of its staff) works: a shift or a day off for each day.
 * weekly: 7 entries, Monday to Sunday. rotating: a cycle that repeats from anchor_date;
 * an employee's schedule_offset moves their start along the cycle (crews A, B, C…).
 */
class WorkSchedule extends Model
{
    use BelongsToCompany;

    public const KINDS = ['weekly' => 'Same every week', 'rotating' => 'Rotating cycle'];

    public const MAX_CYCLE = 56;

    public const WEEKDAYS = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];

    protected $guarded = [];

    private ?Collection $shiftCache = null;

    protected function casts(): array
    {
        return ['days' => 'array', 'anchor_date' => 'date', 'is_default' => 'boolean', 'is_active' => 'boolean'];
    }

    public function employees(): HasMany
    {
        return $this->hasMany(Employee::class);
    }

    /** The company's default schedule, if it has set one up. */
    public static function companyDefault(): ?self
    {
        return static::where('is_active', true)->where('is_default', true)->first();
    }

    public function isRotating(): bool
    {
        return $this->kind === 'rotating';
    }

    public function length(): int
    {
        return max(1, count($this->days ?? []));
    }

    /** @return Collection<int, ShiftTemplate> keyed by id */
    public function shifts(): Collection
    {
        return $this->shiftCache ??= ShiftTemplate::whereIn('id', array_filter($this->days ?? []))->get()->keyBy('id');
    }

    /** Index into days for a date (0 = Monday for weekly schedules, cycle day for rotating ones). */
    public function positionOn(CarbonInterface $date, int $offset = 0): int
    {
        if (! $this->isRotating()) {
            return $date->dayOfWeekIso - 1;
        }
        $n = $this->length();
        $anchor = Carbon::parse(($this->anchor_date ?? $date)->toDateString());
        $diff = (int) round($anchor->diffInDays(Carbon::parse($date->toDateString()), false));

        return ((($diff + $offset) % $n) + $n) % $n;
    }

    public function shiftOn(CarbonInterface $date, int $offset = 0): ?ShiftTemplate
    {
        $id = $this->days[$this->positionOn($date, $offset)] ?? null;

        return $id ? $this->shifts()->get($id) : null;
    }

    /** 1 for a working day, 0.5 for a half-day shift, 0 for a day off. */
    public function dayValue(CarbonInterface $date, int $offset = 0): float
    {
        return $this->valueOf($this->shiftOn($date, $offset));
    }

    /** Working days between two dates (inclusive); public holidays skipped unless $countHolidays. */
    public function workingDaysBetween(CarbonInterface $start, CarbonInterface $end, int $offset = 0, bool $countHolidays = false): float
    {
        $total = 0.0;
        for ($day = Carbon::parse($start->toDateString()); $day->lte($end); $day->addDay()) {
            if ($countHolidays || ! LeaveCalendar::isHoliday($day)) {
                $total += $this->dayValue($day, $offset);
            }
        }

        return $total;
    }

    public function weeklyHours(): float
    {
        $hours = collect($this->days)->sum(fn ($id) => $id ? (float) $this->shifts()->get($id)?->paidHours() : 0);

        return round($hours / $this->length() * 7, 1);
    }

    public function workingDaysPerWeek(): float
    {
        $days = collect($this->days)->sum(fn ($id) => $id ? $this->valueOf($this->shifts()->get($id)) : 0);

        return round($days / $this->length() * 7, 1);
    }

    /** e.g. "Mon–Fri 08:00–17:00 · Sat 08:00–13:00" or "21-day rotation: Morning, Afternoon, Night". */
    public function summary(): string
    {
        if ($this->isRotating()) {
            $names = collect($this->days)->filter()->unique()->map(fn ($id) => $this->shifts()->get($id)?->name)->filter()->implode(', ');

            return $this->length().'-day rotation'.($names ? ': '.$names : '');
        }

        $parts = [];
        $runStart = null;
        foreach (range(0, 7) as $i) {
            $id = $i < 7 ? ($this->days[$i] ?? null) : '__end';
            if ($runStart !== null && $id !== $this->days[$runStart]) {
                $shift = $this->shifts()->get($this->days[$runStart]);
                $label = self::WEEKDAYS[$runStart].($i - 1 > $runStart ? '–'.self::WEEKDAYS[$i - 1] : '');
                $parts[] = $label.' '.($shift?->timesLabel() ?? '');
                $runStart = null;
            }
            if ($i < 7 && $id && $runStart === null) {
                $runStart = $i;
            }
        }

        return $parts ? implode(' · ', $parts) : 'No working days set';
    }

    /** For the live leave-day counter in the browser. */
    public function forJs(int $offset = 0): array
    {
        return [
            'kind' => $this->kind,
            'values' => collect($this->days)->map(fn ($id) => $id ? $this->valueOf($this->shifts()->get($id)) : 0)->values()->all(),
            'anchor' => $this->anchor_date?->toDateString(),
            'offset' => $offset,
        ];
    }

    private function valueOf(?ShiftTemplate $shift): float
    {
        return $shift ? ($shift->is_half_day ? 0.5 : 1.0) : 0.0;
    }
}
