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

    // Statutory returns: day of the following month each is due (ZRA, NAPSA, NHIMA); WCFCB is yearly.
    // The Super Admin can override per rule set (statutory_rule_versions.filing_due_days).
    'filing_due_days' => ['PAYE' => 10, 'NAPSA' => 10, 'NHIMA' => 10, 'SDL' => 10, 'WHT' => 14],
    'wcfcb_annual_due' => '03-31', // return of earnings for the previous year

    'agencies' => [
        'PAYE' => ['name' => 'PAYE', 'body' => 'Zambia Revenue Authority'],
        'NAPSA' => ['name' => 'NAPSA', 'body' => 'National Pension Scheme Authority'],
        'NHIMA' => ['name' => 'NHIMA', 'body' => 'National Health Insurance Management Authority'],
        'SDL' => ['name' => 'Skills Development Levy', 'body' => 'Zambia Revenue Authority'],
        'WHT' => ['name' => 'Withholding tax', 'body' => 'Zambia Revenue Authority'],
        'WCFCB' => ['name' => "Workers' Compensation", 'body' => "Workers' Compensation Fund Control Board"],
    ],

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

    // Provinces and districts (116 districts, per the Districts of Zambia list as of 2021).
    // 'capital' is the provincial capital; 'districts' are the district towns used in address pickers.
    'provinces' => [
        'Central' => ['code' => 'ZM-02', 'capital' => 'Kabwe', 'districts' => ['Chibombo', 'Chisamba', 'Chitambo', 'Kabwe', 'Kapiri Mposhi', 'Luano', 'Mkushi', 'Mumbwa', 'Ngabwe', 'Serenje', 'Shibuyunji']],
        'Copperbelt' => ['code' => 'ZM-08', 'capital' => 'Ndola', 'districts' => ['Chililabombwe', 'Chingola', 'Kalulushi', 'Kitwe', 'Luanshya', 'Lufwanyama', 'Masaiti', 'Mpongwe', 'Mufulira', 'Ndola']],
        'Eastern' => ['code' => 'ZM-03', 'capital' => 'Chipata', 'districts' => ['Chadiza', 'Chama', 'Chasefu', 'Chipangali', 'Chipata', 'Kasenengwa', 'Katete', 'Lumezi', 'Lundazi', 'Lusangazi', 'Mambwe', 'Nyimba', 'Petauke', 'Sinda', 'Vubwi']],
        'Luapula' => ['code' => 'ZM-04', 'capital' => 'Mansa', 'districts' => ['Chembe', 'Chiengi', 'Chifunabuli', 'Chipili', 'Kawambwa', 'Lunga', 'Mansa', 'Milenge', 'Mwansabombwe', 'Mwense', 'Nchelenge', 'Samfya']],
        'Lusaka' => ['code' => 'ZM-09', 'capital' => 'Lusaka', 'districts' => ['Chilanga', 'Chongwe', 'Kafue', 'Luangwa', 'Lusaka', 'Rufunsa']],
        'Muchinga' => ['code' => 'ZM-10', 'capital' => 'Chinsali', 'districts' => ['Chinsali', 'Isoka', 'Kanchibiya', 'Lavushimanda', 'Mafinga', 'Mpika', 'Nakonde', "Shiwang'andu"]],
        'Northern' => ['code' => 'ZM-05', 'capital' => 'Kasama', 'districts' => ['Chilubi', 'Kaputa', 'Kasama', 'Lunte', 'Lupososhi', 'Luwingu', 'Mbala', 'Mporokoso', 'Mpulungu', 'Mungwi', 'Nsama', 'Senga']],
        'North-Western' => ['code' => 'ZM-06', 'capital' => 'Solwezi', 'districts' => ['Chavuma', 'Ikelenge', 'Kabompo', 'Kalumbila', 'Kasempa', 'Manyinga', 'Mufumbwe', 'Mushindamo', 'Mwinilunga', 'Solwezi', 'Zambezi']],
        'Southern' => ['code' => 'ZM-07', 'capital' => 'Choma', 'districts' => ['Chikankata', 'Chirundu', 'Choma', 'Gwembe', 'Itezhi-Tezhi', 'Kalomo', 'Kazungula', 'Livingstone', 'Mazabuka', 'Monze', 'Namwala', 'Pemba', 'Siavonga', 'Sinazongwe', 'Zimba']],
        'Western' => ['code' => 'ZM-01', 'capital' => 'Mongu', 'districts' => ['Kalabo', 'Kaoma', 'Limulunga', 'Luampa', 'Lukulu', 'Mitete', 'Mongu', 'Mulobezi', 'Mwandi', 'Nalolo', 'Nkeyema', 'Senanga', 'Sesheke', "Shang'ombo", 'Sikongo', 'Sioma']],
    ],
];
