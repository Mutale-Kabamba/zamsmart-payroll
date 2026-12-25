<?php

use Carbon\CarbonImmutable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The app used to run on UTC; it now runs on Lusaka time (config app.timezone, CAT = UTC+2, no DST).
 * Timestamps already saved were written as UTC wall-clock values, so move them forward by the
 * timezone's offset to keep them meaning the same moment. Date-only columns are not touched,
 * and neither are integer time columns (sessions, cache, jobs).
 * A brand-new install (no users yet) has nothing to move.
 */
return new class extends Migration
{
    private const TYPES = ['datetime', 'timestamp', 'timestamptz', 'datetime2', 'datetimeoffset'];

    public function up(): void
    {
        $this->shift(+1);
    }

    public function down(): void
    {
        $this->shift(-1);
    }

    private function shift(int $direction): void
    {
        $minutes = (int) (CarbonImmutable::now(config('app.timezone'))->utcOffset());
        if ($minutes === 0 || ! Schema::hasTable('users') || ! DB::table('users')->exists()) {
            return;
        }
        $minutes *= $direction;
        $grammar = DB::getQueryGrammar();

        foreach (Schema::getTableListing(schemaQualified: false) as $table) {
            if ($table === 'migrations') {
                continue;
            }
            foreach (Schema::getColumns($table) as $column) {
                if (! in_array(strtolower($column['type_name']), self::TYPES, true)) {
                    continue;
                }
                $col = $grammar->wrap($column['name']);
                DB::table($table)->whereNotNull($column['name'])->update([
                    $column['name'] => DB::raw($this->addMinutes($col, $minutes)),
                ]);
            }
        }
    }

    private function addMinutes(string $col, int $minutes): string
    {
        return match (DB::getDriverName()) {
            'sqlite' => "datetime({$col}, '".sprintf('%+d', $minutes)." minutes')",
            'mysql', 'mariadb' => "DATE_ADD({$col}, INTERVAL {$minutes} MINUTE)",
            'pgsql' => "{$col} + interval '{$minutes} minutes'",
            'sqlsrv' => "DATEADD(minute, {$minutes}, {$col})",
            default => throw new RuntimeException('Unsupported database driver for the timezone shift.'),
        };
    }
};
