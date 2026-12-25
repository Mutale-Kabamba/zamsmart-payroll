<?php

namespace App\Support;

use Carbon\Carbon;
use Carbon\CarbonInterface;

/** Zambian working days: Monday to Friday, less public holidays (config/zambia.php). */
class LeaveCalendar
{
    /** @var array<int, array<string, string>> */
    private static array $cache = [];

    /** @return array<string, string> 'Y-m-d' => name, observed dates (Sunday holidays move to Monday) */
    public static function holidays(int $year): array
    {
        if (isset(self::$cache[$year])) {
            return self::$cache[$year];
        }

        $days = [];
        $add = function (CarbonInterface $date, string $name, bool $observeOnMonday = true) use (&$days) {
            $date = Carbon::instance($date);
            if ($observeOnMonday && $date->isSunday()) {
                $date = $date->copy()->addDay();
                $name .= ' (observed)';
            }
            // Two holidays on one day: the second is not lost but does not add a working day either.
            $key = $date->toDateString();
            $days[$key] = isset($days[$key]) ? $days[$key].' / '.$name : $name;
        };

        foreach (config('zambia.public_holidays', []) as $monthDay => $name) {
            $add(Carbon::createFromFormat('Y-m-d', "{$year}-{$monthDay}")->startOfDay(), $name);
        }

        if (config('zambia.movable_holidays', true)) {
            $easter = self::easterSunday($year);
            $add($easter->copy()->subDays(2), 'Good Friday', false);
            $add($easter->copy()->subDay(), 'Holy Saturday', false);
            $add($easter->copy()->addDay(), 'Easter Monday', false);

            $heroes = Carbon::create($year, 7, 1)->startOfDay();
            $heroes = $heroes->isMonday() ? $heroes : $heroes->next(CarbonInterface::MONDAY);
            $add($heroes, "Heroes' Day", false);
            $add($heroes->copy()->addDay(), 'Unity Day', false);

            $farmers = Carbon::create($year, 8, 1)->startOfDay();
            $farmers = $farmers->isMonday() ? $farmers : $farmers->next(CarbonInterface::MONDAY);
            $add($farmers, "Farmers' Day", false);
        }

        foreach (config('zambia.extra_holidays', []) as $date => $name) {
            if (str_starts_with($date, (string) $year)) {
                $add(Carbon::parse($date)->startOfDay(), $name, false);
            }
        }

        ksort($days);

        return self::$cache[$year] = $days;
    }

    public static function isHoliday(CarbonInterface $date): bool
    {
        return isset(self::holidays($date->year)[$date->toDateString()]);
    }

    public static function isWorkingDay(CarbonInterface $date): bool
    {
        return ! $date->isWeekend() && ! self::isHoliday($date);
    }

    /** Working days from start to end inclusive; a half day counts 0.5 (single-day requests only). */
    /**
     * Leave days between two dates (inclusive), skipping public holidays. With a work schedule, its
     * days off are skipped and half-day shifts count 0.5; without one, Monday to Friday is assumed.
     */
    public static function workingDays(CarbonInterface $start, CarbonInterface $end, bool $halfDay = false, ?\App\Models\WorkSchedule $schedule = null, int $offset = 0): float
    {
        $start = Carbon::instance($start)->startOfDay();
        $end = Carbon::instance($end)->startOfDay();
        if ($end->lt($start)) {
            return 0.0;
        }
        if ($schedule) {
            $days = $schedule->workingDaysBetween($start, $end, $offset);

            return ($halfDay && $days > 0 && $start->equalTo($end)) ? 0.5 : $days;
        }

        $count = 0;
        for ($day = $start->copy(); $day->lte($end); $day->addDay()) {
            if (self::isWorkingDay($day)) {
                $count++;
            }
        }

        if ($halfDay && $count === 1 && $start->equalTo($end)) {
            return 0.5;
        }

        return (float) $count;
    }

    /** @return array<string, string> holidays inside the range */
    public static function holidaysBetween(CarbonInterface $start, CarbonInterface $end): array
    {
        $found = [];
        for ($year = $start->year; $year <= $end->year; $year++) {
            foreach (self::holidays($year) as $date => $name) {
                if ($date >= $start->toDateString() && $date <= $end->toDateString()) {
                    $found[$date] = $name;
                }
            }
        }

        return $found;
    }

    /** Anonymous Gregorian algorithm (no calendar extension needed). */
    public static function easterSunday(int $year): Carbon
    {
        $a = $year % 19;
        $b = intdiv($year, 100);
        $c = $year % 100;
        $d = intdiv($b, 4);
        $e = $b % 4;
        $f = intdiv($b + 8, 25);
        $g = intdiv($b - $f + 1, 3);
        $h = (19 * $a + $b - $d - $g + 15) % 30;
        $i = intdiv($c, 4);
        $k = $c % 4;
        $l = (32 + 2 * $e + 2 * $i - $h - $k) % 7;
        $m = intdiv($a + 11 * $h + 22 * $l, 451);
        $month = intdiv($h + $l - 7 * $m + 114, 31);
        $day = (($h + $l - 7 * $m + 114) % 31) + 1;

        return Carbon::create($year, $month, $day)->startOfDay();
    }

    /** For the portal's live day count. */
    public static function holidayListForJs(): array
    {
        $year = (int) now()->format('Y');

        return array_keys(self::holidays($year) + self::holidays($year + 1));
    }
}
