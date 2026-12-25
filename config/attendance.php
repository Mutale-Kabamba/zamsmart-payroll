<?php

// Optional attendance & shifts module. Work schedules (how each employer operates) live in work_schedules.
return [
    // Rota times ("07:00") and work dates are wall-clock times here; timestamps are stored in the app timezone.
    'timezone' => env('ATTENDANCE_TIMEZONE', env('APP_TIMEZONE', 'Africa/Lusaka')),

    // Starting points for Settings -> Working hours. Each one creates the shifts it needs (hours editable
    // before saving) and a work schedule. days: shift keys per day, null = day off.
    // Weekly = 7 entries Monday to Sunday; rotating = a cycle that repeats from its start date.
    'presets' => [
        'weekdays' => [
            'label' => 'Monday to Friday', 'hint' => 'Weekends off. Set your own hours, e.g. 08:00 to 17:00 or a standard 9 to 5.', 'kind' => 'weekly',
            'shifts' => ['day' => ['name' => 'Office hours', 'start' => '08:00', 'end' => '17:00', 'break' => 60]],
            'days' => ['day', 'day', 'day', 'day', 'day', null, null],
        ],
        'weekdays_saturday' => [
            'label' => 'Monday to Friday + Saturday half day', 'hint' => 'Common for shops and branches. Set your own weekday and Saturday hours; Saturday counts as half a day for leave and pay.', 'kind' => 'weekly',
            'shifts' => [
                'day' => ['name' => 'Weekday', 'start' => '08:00', 'end' => '17:00', 'break' => 60],
                'sat' => ['name' => 'Saturday half day', 'start' => '08:00', 'end' => '13:00', 'break' => 0, 'half_day' => true],
            ],
            'days' => ['day', 'day', 'day', 'day', 'day', 'sat', null],
        ],
        'three_shifts' => [
            'label' => 'Rotating 3 shifts: Morning, Afternoon, Night', 'hint' => 'A week of mornings, then afternoons, then nights (5 on, 2 off each). For factories, mines and 24-hour sites.', 'kind' => 'rotating',
            'shifts' => [
                'm' => ['name' => 'Morning', 'start' => '06:00', 'end' => '14:00', 'break' => 30],
                'a' => ['name' => 'Afternoon', 'start' => '14:00', 'end' => '22:00', 'break' => 30],
                'n' => ['name' => 'Night', 'start' => '22:00', 'end' => '06:00', 'break' => 30, 'night' => true],
            ],
            'days' => ['m', 'm', 'm', 'm', 'm', null, null, 'a', 'a', 'a', 'a', 'a', null, null, 'n', 'n', 'n', 'n', 'n', null, null],
        ],
        '4on4off' => [
            'label' => '12-hour: 4 days, 4 off, 4 nights, 4 off', 'hint' => 'Security and continuous operations.', 'kind' => 'rotating',
            'shifts' => [
                'd' => ['name' => 'Day 12h', 'start' => '06:00', 'end' => '18:00', 'break' => 60],
                'n' => ['name' => 'Night 12h', 'start' => '18:00', 'end' => '06:00', 'break' => 60, 'night' => true],
            ],
            'days' => ['d', 'd', 'd', 'd', null, null, null, null, 'n', 'n', 'n', 'n', null, null, null, null],
        ],
        'pitman' => [
            'label' => '12-hour Pitman 2-2-3', 'hint' => '14-day cycle: 2 on, 2 off, 3 on, 2 off, 2 on, 3 off.', 'kind' => 'rotating',
            'shifts' => ['d' => ['name' => 'Day 12h', 'start' => '06:00', 'end' => '18:00', 'break' => 60]],
            'days' => ['d', 'd', null, null, 'd', 'd', 'd', null, null, 'd', 'd', null, null, null],
        ],
        '2-2-4' => [
            'label' => '12-hour: 2 days, 2 nights, 4 off', 'hint' => '8-day cycle used on 24-hour sites.', 'kind' => 'rotating',
            'shifts' => [
                'd' => ['name' => 'Day 12h', 'start' => '06:00', 'end' => '18:00', 'break' => 60],
                'n' => ['name' => 'Night 12h', 'start' => '18:00', 'end' => '06:00', 'break' => 60, 'night' => true],
            ],
            'days' => ['d', 'd', 'n', 'n', null, null, null, null],
        ],
        'custom' => [
            'label' => 'Build my own', 'hint' => 'Start from a blank week and pick the shift for each day.', 'kind' => 'weekly',
            'shifts' => [],
            'days' => [null, null, null, null, null, null, null],
        ],
    ],

    // Overtime is counted in steps of this many hours (0.25 = 15 minutes).
    'rounding_hours' => 0.25,

    // A reading less accurate than this (metres) is kept but flagged.
    'max_accuracy_m' => 150,

    // An open clock-in older than this is treated as forgotten and not auto-closed.
    'max_shift_hours' => 20,

    // Code of the pay component used for night-shift allowance lines when pulling attendance into payroll.
    'night_component_code' => 'NIGHT',

    // Default minutes an employee must be away from site after COB before auto clock-out triggers.
    'auto_clock_out_after_away_minutes' => 20,

    // Web Push (VAPID) credentials — generate via `php artisan zamsmart:vapid-keys`.
    'vapid' => [
        'subject' => env('VAPID_SUBJECT', 'mailto:zamsmartpayroll@gmail.com'),
        'public_key' => env('VAPID_PUBLIC_KEY'),
        'private_key' => env('VAPID_PRIVATE_KEY'),
    ],
];
