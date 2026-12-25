<?php

/*
| Zambian calendar and leave defaults.
|
| Public holidays follow the Public Holidays Act (Cap. 272) as amended. Fixed-date holidays are listed
| by month-day; Easter and the "first Monday" holidays are worked out each year in App\Support\LeaveCalendar.
| A holiday falling on a Sunday is observed on the Monday. Add one-off holidays declared by the
| President (e.g. election days) under 'extra_holidays'.
|
| Leave defaults are drafted from the Employment Code Act No. 3 of 2019 and should be confirmed with
| a legal adviser; each employer can change them under Settings -> Leave types.
*/

return [
    'public_holidays' => [
        '01-01' => "New Year's Day",
        '03-08' => "International Women's Day",
        '03-12' => 'Youth Day',
        '04-28' => 'Kenneth Kaunda Day',
        '05-01' => 'Labour Day',
        '05-25' => 'Africa Freedom Day',
        '10-18' => 'National Day of Prayer',
        '10-24' => 'Independence Day',
        '12-25' => 'Christmas Day',
    ],

    // Worked out per year: Good Friday, Holy Saturday, Easter Monday, Heroes Day (1st Monday of July),
    // Unity Day (the Tuesday after), Farmers' Day (1st Monday of August).
    'movable_holidays' => true,

    // 'YYYY-MM-DD' => 'Name'
    'extra_holidays' => [],

    // Default leave types for a new employer.
    // days_per_year: null = no yearly limit. accrues: balance is built up by payroll each month (annual leave).
    'leave_types' => [
        ['code' => 'annual', 'name' => 'Annual leave', 'days_per_year' => 24, 'is_paid' => true, 'accrues' => true, 'allow_negative' => false, 'sort' => 1],
        ['code' => 'sick', 'name' => 'Sick leave', 'days_per_year' => 90, 'is_paid' => true, 'accrues' => false, 'allow_negative' => false, 'sort' => 2],
        ['code' => 'maternity', 'name' => 'Maternity leave', 'days_per_year' => 98, 'is_paid' => true, 'accrues' => false, 'allow_negative' => false, 'sort' => 3],
        ['code' => 'paternity', 'name' => 'Paternity leave', 'days_per_year' => 5, 'is_paid' => true, 'accrues' => false, 'allow_negative' => false, 'sort' => 4],
        ['code' => 'compassionate', 'name' => 'Compassionate leave', 'days_per_year' => 12, 'is_paid' => true, 'accrues' => false, 'allow_negative' => false, 'sort' => 5],
        ['code' => 'family', 'name' => 'Family responsibility leave', 'days_per_year' => 7, 'is_paid' => true, 'accrues' => false, 'allow_negative' => false, 'sort' => 6],
        ['code' => 'unpaid', 'name' => 'Unpaid leave', 'days_per_year' => null, 'is_paid' => false, 'accrues' => false, 'allow_negative' => true, 'sort' => 7],
    ],
];
