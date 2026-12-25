<?php

/*
|--------------------------------------------------------------------------
| ZamSmart Payroll — Pricing Tiers, Feature Matrix & Launch Promo (ZMW)
|--------------------------------------------------------------------------
|
| Single source of truth for the public /pricing page, billing calculator,
| and backend feature gating (App\Services\PlanGateService).
|
*/

return [
    'currency' => 'ZMW',
    'currency_symbol' => 'K',

    // Every approved employer gets ALL features free until this date (00:00 Africa/Lusaka).
    // From this date onward, features lock per subscription tier (new sign-ups still get a 14-day trial).
    'free_until' => env('PLANS_FREE_UNTIL', '2027-04-01'),

    // Trial length for new employers approved after the free launch period ends.
    'trial_days' => 14,

    // Payment details shown on Employer Billing invoices (manual MoMo / Bank transfer).
    'payment_instructions' => [
        'mtn_momo' => 'MTN MoMo: +260 772 640 546 (ZamSmart Payroll)',
        'airtel_money' => 'Airtel Money: +260 772 640 546 (ZamSmart Payroll)',
        'zamtel_momo' => 'Zamtel MoMo: +260 772 640 546 (ZamSmart Payroll)',
        'bank_transfer' => 'Bank Transfer: Request invoice reference via zamsmartpayroll@gmail.com',
    ],

    'plans' => [
        'starter' => [
            'name' => 'Starter',
            'tagline' => 'Small businesses replacing Excel spreadsheets',
            'popular' => false,
            'monthly_price' => 250,
            'annual_price' => 2500, // 10x monthly = 2 months free (saves K500)
            'annual_savings' => 500,
            'included_staff' => 12,
            'extra_staff_rate' => 20,
            'support' => 'Email / Docs',
            'anomaly_level' => 'basic',
            'payout_presets' => 'generic',
            'features' => [
                'core_payroll',
                'basic_exports',
                'versioned_rules',
                'bulk_import',
                'email_whatsapp_payslips',
                'employee_portal_pwa',
                'anomaly_basic',
                'recalc_drawer',
                'hr_documents_leave',
                'payout_generic',
            ],
        ],
        'growth' => [
            'name' => 'Growth',
            'tagline' => 'Growing SMEs, NGOs & contract-based teams',
            'popular' => true,
            'monthly_price' => 750,
            'annual_price' => 7500, // saves K1,500
            'annual_savings' => 1500,
            'included_staff' => 50,
            'extra_staff_rate' => 20,
            'support' => 'WhatsApp + Email',
            'anomaly_level' => 'all',
            'payout_presets' => 'all',
            'features' => [
                'core_payroll',
                'basic_exports',
                'versioned_rules',
                'gratuity_tracking',
                'bulk_import',
                'usd_contracts',
                'contractor_wht',
                'email_whatsapp_payslips',
                'employee_portal_pwa',
                'qr_verify_payslips',
                'anomaly_basic',
                'anomaly_all',
                'recalc_drawer',
                'team_roles',
                'hr_documents_leave',
                'loans_and_advances',
                'eca_contract_builder',
                'payout_generic',
                'payout_all_presets',
                'advanced_exports',
            ],
        ],
        'enterprise' => [
            'name' => 'Enterprise',
            'tagline' => 'Established firms needing approvals & controls',
            'popular' => false,
            'monthly_price' => 1650,
            'annual_price' => 16500, // saves K3,300
            'annual_savings' => 3300,
            'included_staff' => 150,
            'extra_staff_rate' => 15,
            'support' => 'Priority SLA',
            'anomaly_level' => 'all',
            'payout_presets' => 'all',
            'features' => [
                'core_payroll',
                'basic_exports',
                'versioned_rules',
                'gratuity_tracking',
                'bulk_import',
                'usd_contracts',
                'contractor_wht',
                'off_cycle_and_reopen',
                'email_whatsapp_payslips',
                'employee_portal_pwa',
                'qr_verify_payslips',
                'custom_email_sender',
                'anomaly_basic',
                'anomaly_all',
                'recalc_drawer',
                'team_roles',
                'maker_checker',
                'hr_documents_leave',
                'loans_and_advances',
                'eca_contract_builder',
                'attendance_and_shifts',
                'payout_generic',
                'payout_all_presets',
                'advanced_exports',
            ],
        ],
        'custom' => [
            'name' => 'Custom / Bureau',
            'tagline' => 'Holding groups, accounting firms & ERP integrations',
            'popular' => false,
            'monthly_price' => null,
            'annual_price' => null,
            'annual_savings' => null,
            'included_staff' => null,
            'extra_staff_rate' => null,
            'support' => 'Dedicated contact',
            'anomaly_level' => 'custom',
            'payout_presets' => 'custom',
            'features' => [
                'core_payroll',
                'basic_exports',
                'versioned_rules',
                'gratuity_tracking',
                'bulk_import',
                'usd_contracts',
                'contractor_wht',
                'off_cycle_and_reopen',
                'email_whatsapp_payslips',
                'employee_portal_pwa',
                'qr_verify_payslips',
                'custom_email_sender',
                'anomaly_basic',
                'anomaly_all',
                'recalc_drawer',
                'team_roles',
                'maker_checker',
                'hr_documents_leave',
                'loans_and_advances',
                'eca_contract_builder',
                'attendance_and_shifts',
                'multi_company_switcher',
                'erp_connectors',
                'payout_generic',
                'payout_all_presets',
                'advanced_exports',
            ],
        ],
    ],

    // Used to render the full public Feature Matrix table accurately (aligned to current codebase).
    'matrix' => [
        'Core Payroll & Zambian Compliance' => [
            ['label' => 'PAYE (incl. 2027 bands), NAPSA, NHIMA, SDL, WCFCB', 'status' => 'Live', 'tiers' => ['Yes', 'Yes', 'Yes', 'Yes']],
            ['label' => 'ZRA PAYE, NAPSA, NHIMA & Generic CSV exports', 'status' => 'Live', 'tiers' => ['Yes', 'Yes', 'Yes', 'Yes']],
            ['label' => 'Versioned statutory rules & immutable payslip snapshots', 'status' => 'Live', 'tiers' => ['Yes', 'Yes', 'Yes', 'Yes']],
            ['label' => 'Fixed-term gratuity accrual & 30-day contract expiry alerts', 'status' => 'Live', 'tiers' => ['—', 'Yes', 'Yes', 'Yes']],
            ['label' => 'Bulk Excel/CSV employee & monthly payroll input imports', 'status' => 'Live', 'tiers' => ['Yes', 'Yes', 'Yes', 'Yes']],
            ['label' => 'USD contracts paid in ZMW at the run\'s exchange rate', 'status' => 'Live', 'tiers' => ['—', 'Yes', 'Yes', 'Yes']],
            ['label' => 'Contractor WHT tracking & Compliance Centre (/returns) reminders', 'status' => 'Live', 'tiers' => ['—', 'Yes', 'Yes', 'Yes']],
            ['label' => 'Off-cycle / bonus runs, safe reopen (revisions) & back pay', 'status' => 'Live', 'tiers' => ['—', '—', 'Yes', 'Yes']],
        ],
        'Payslips, Portal & Distribution' => [
            ['label' => 'Queued email PDF payslips & 14-day signed WhatsApp links', 'status' => 'Live', 'tiers' => ['Yes', 'Yes', 'Yes', 'Yes']],
            ['label' => 'Offline-ready Employee Portal PWA (Home, Payslips, Leave, Docs, Requests)', 'status' => 'Live', 'tiers' => ['Yes', 'Yes', 'Yes', 'Yes']],
            ['label' => 'Public QR / code payslip authenticity verification (/verify)', 'status' => 'Live', 'tiers' => ['—', 'Yes', 'Yes', 'Yes']],
            ['label' => 'Custom branded email sender (per-company SMTP / From)', 'status' => 'Planned', 'tiers' => ['—', '—', 'Yes', 'Yes']],
        ],
        'Smart Controls, Approvals & Security' => [
            ['label' => 'Smart Anomaly Engine (net pay, min wage, ECA s.68, dup bank)', 'status' => 'Live', 'tiers' => ['Basic (3)', 'All rules', 'All rules', 'All + custom']],
            ['label' => 'Slide-over recalculation drawer & live preview', 'status' => 'Live', 'tiers' => ['Yes', 'Yes', 'Yes', 'Yes']],
            ['label' => 'Team roles (Admin vs HR / Accountant) & Ctrl+K search', 'status' => 'Live', 'tiers' => ['—', 'Yes', 'Yes', 'Yes']],
            ['label' => 'Maker-checker dual approval & bank-detail change gate', 'status' => 'Live', 'tiers' => ['—', '—', 'Yes', 'Yes']],
        ],
        'HR, Workforce & Multi-Entity' => [
            ['label' => 'Staff files, Document Vault & Leave (types, ledger, working-day count)', 'status' => 'Live', 'tiers' => ['Yes', 'Yes', 'Yes', 'Yes']],
            ['label' => 'Salary advances & loan installment ledger (auto-recovery)', 'status' => 'Live', 'tiers' => ['—', 'Yes', 'Yes', 'Yes']],
            ['label' => 'Written contract builder (ECA 2019) & e-signature accept', 'status' => 'Live', 'tiers' => ['—', 'Yes', 'Yes', 'Yes']],
            ['label' => 'Smart Attendance & Shifts (GPS geofence, lunch window, 20-min COB auto-out, apologies, push)', 'status' => 'Live', 'tiers' => ['—', '—', 'Yes', 'Yes']],
            ['label' => 'Multi-company Group Switcher', 'status' => 'Live', 'tiers' => ['—', '—', '—', 'Yes']],
            ['label' => 'ERP / accounting connectors', 'status' => 'Planned', 'tiers' => ['—', '—', '—', 'Yes']],
        ],
        'Reporting, Exports & Support' => [
            ['label' => 'Bank/MoMo payout presets (Zanaco, FNB, Stanbic, Absa, Airtel, MTN)', 'status' => 'Live', 'tiers' => ['Generic CSV', 'All 7 presets', 'All 7 presets', 'All + custom']],
            ['label' => 'Advanced Excel exports (.xlsx: SDL, WCFCB, Variance, Gratuity, GL)', 'status' => 'Live', 'tiers' => ['—', 'Yes', 'Yes', 'Yes']],
            ['label' => 'Support channel', 'status' => 'Live', 'tiers' => ['Email / Docs', 'WhatsApp + Email', 'Priority SLA', 'Dedicated']],
        ],
    ],

    'addons' => [
        ['key' => 'self_serve', 'label' => 'Self-serve onboarding & templates', 'price' => 0, 'price_label' => 'K0', 'billing' => 'Included in all plans'],
        ['key' => 'dfy_small', 'label' => 'Done-For-You Setup (1–20 staff)', 'price' => 1500, 'price_label' => 'K1,500', 'billing' => 'One-off optional'],
        ['key' => 'dfy_medium', 'label' => 'Done-For-You Setup (21–100 staff)', 'price' => 3000, 'price_label' => 'K3,000', 'billing' => 'One-off optional'],
        ['key' => 'bureau_discount', 'label' => 'Accountant / Bureau Partner (5+ clients)', 'price' => null, 'price_label' => '20% off', 'billing' => 'Per client tenant'],
    ],

    // Friendly labels for upgrade prompts when a route is locked.
    'feature_labels' => [
        'contractor_wht' => ['title' => 'Contractors & WHT / Compliance Centre', 'min_plan' => 'Growth'],
        'off_cycle_and_reopen' => ['title' => 'Off-cycle runs, safe reopen & back pay', 'min_plan' => 'Enterprise'],
        'loans_and_advances' => ['title' => 'Loans & Salary Advances', 'min_plan' => 'Growth'],
        'eca_contract_builder' => ['title' => 'Written Contract Builder & E-Signing', 'min_plan' => 'Growth'],
        'attendance_and_shifts' => ['title' => 'Smart Attendance & Shifts', 'min_plan' => 'Enterprise'],
        'multi_company_switcher' => ['title' => 'Multi-company Group Switcher', 'min_plan' => 'Custom / Bureau'],
        'maker_checker' => ['title' => 'Maker-checker & Bank-change Approval Gate', 'min_plan' => 'Enterprise'],
        'team_roles' => ['title' => 'Team Roles & Access Management', 'min_plan' => 'Growth'],
        'qr_verify_payslips' => ['title' => 'QR Payslip Verification', 'min_plan' => 'Growth'],
        'advanced_exports' => ['title' => 'Advanced Excel Reports (.xlsx)', 'min_plan' => 'Growth'],
    ],
];
