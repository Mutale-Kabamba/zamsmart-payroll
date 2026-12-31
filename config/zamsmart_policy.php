<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Confirmed ZamSmart Statutory & Compliance Policy Decisions (Dec 2026)
    |--------------------------------------------------------------------------
    | Documented from owner review of the GemarPay v1.6.4 alignment audit.
    */

    // 1. Fixed-term gratuity: NAPSA-applicable, PAYE-exempt (aligned with GemarPay).
    'gratuity_napsa_applicable' => true,
    'gratuity_paye_exempt' => true,

    // 2. Pay in lieu of notice: do NOT blanket-apply all 4 employee statutory deductions.
    'notice_pay_blanket_employee_deductions' => false,

    // 3. Half-pay sick days: gratuity accrues on reduced (half) pay actually earned
    //    unless a contract / HR policy explicitly overrides to full basic salary.
    'gratuity_accrues_on_reduced_sick_pay' => true,

    // 4. Data Protection Act 2021 (Zambia): planned pre-launch compliance gate.
    'dpa_2021_status' => 'pre_launch_planned',

    // 5. Pre-launch Countdown Lock: when true, ONLY the countdown page and its
    //    contribution / early-access forms are accessible. Set COUNTDOWN_LOCK=false
    //    in .env / Laravel Cloud to lift the lock and open the full site.
    'countdown_lock' => (bool) env('COUNTDOWN_LOCK', true),
];
