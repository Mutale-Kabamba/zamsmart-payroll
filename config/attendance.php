<?php

// Rota patterns. Each is a repeating cycle from the start date: D = day shift, N = night shift, O = off.
// "weekdays" follows the calendar instead (Mon–Fri on, weekends off).
return [
    // Rota times ("07:00") and work dates are wall-clock times here; timestamps are stored in the app timezone.
    'timezone' => env('ATTENDANCE_TIMEZONE', env('APP_TIMEZONE', 'Africa/Lusaka')),

    'patterns' => [
        'weekdays' => ['label' => 'Monday to Friday', 'cycle' => null],
        '4on4off' => ['label' => '4 on, 4 off', 'cycle' => ['D', 'D', 'D', 'D', 'O', 'O', 'O', 'O']],
        'pitman' => ['label' => 'Pitman 2-2-3 (14-day cycle)', 'cycle' => ['D', 'D', 'O', 'O', 'D', 'D', 'D', 'O', 'O', 'D', 'D', 'O', 'O', 'O']],
        '2-2-4' => ['label' => '2 days, 2 nights, 4 off', 'cycle' => ['D', 'D', 'N', 'N', 'O', 'O', 'O', 'O']],
        'custom' => ['label' => 'Custom (type the cycle)', 'cycle' => null],
    ],

    // Overtime is counted in steps of this many hours (0.25 = 15 minutes).
    'rounding_hours' => 0.25,

    // A reading less accurate than this (metres) is kept but flagged.
    'max_accuracy_m' => 150,

    // An open clock-in older than this is treated as forgotten and not auto-closed.
    'max_shift_hours' => 20,

    // Code of the pay component used for night-shift allowance lines when pulling attendance into payroll.
    'night_component_code' => 'NIGHT',
];
