<?php

/*
| Written contract builder — Employment Code Act No. 3 of 2019.
|
| The checklist and defaults below are a drafting aid prepared from the Act and need review by a
| Zambian employment lawyer before being relied on. Employers can change any clause per contract.
*/

return [
    // Particulars every written contract should state. Keys are paths in the contract's particulars.
    'particulars' => [
        'employer.name' => 'Employer name',
        'employer.address' => 'Employer address',
        'employee.full_name' => 'Employee full name',
        'employee.nrc' => 'Employee NRC number',
        'employee.address' => 'Employee residential address',
        'job.title' => 'Job title',
        'job.duties' => 'Main duties',
        'job.place_of_work' => 'Place of work',
        'term.start_date' => 'Start date',
        'term.contract_type' => 'Type and length of contract',
        'pay.basic_salary' => 'Basic pay',
        'pay.pay_day' => 'When pay is made',
        'pay.payment_method' => 'How pay is made',
        'hours.hours_per_week' => 'Normal hours of work',
        'hours.days' => 'Working days',
        'leave.annual_days_per_month' => 'Annual leave entitlement',
        'notice.notice_days' => 'Notice period',
        'signatory.name' => 'Person signing for the employer',
    ],

    'defaults' => [
        'probation_months' => 3,
        'hours_per_week' => 48,
        'days' => 'Monday to Friday',
        'notice_days' => 30,
        'gratuity_percent' => 25, // fixed-term contracts: at least 25% of basic pay earned
        'annual_days_per_month' => 2,
    ],

    // Contracts of six months or more: the Labour Commissioner is told within this many days of signing.
    'commissioner_notice_min_months' => 6,
    'commissioner_notice_days' => 30,

    'max_probation_months' => 3,
    'min_notice_days' => 30,
    'min_gratuity_percent' => 25,
];
