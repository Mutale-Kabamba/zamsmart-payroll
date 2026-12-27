<?php

/*
|--------------------------------------------------------------------------
| Approval chains
|--------------------------------------------------------------------------
|
| What can be approved, who can approve it, and the ready-made starting points
| ("presets") an employer can apply on Settings → Approvals. Every step of a
| preset stays editable. A step is: label, approver, optional named user ids
| and an optional minimum amount (the step only applies above it).
|
| The `default` chain of each type is what an employer gets before they set
| anything up; it matches how ZamSmart approved things before chains existed.
|
*/

return [

    'max_steps' => 4,

    'stages' => [
        'initiate' => 'Initiate',
        'prepare' => 'Prepare',
        'check' => 'Check',
        'approve' => 'Approve',
    ],

    'types' => [
        'payroll_run' => [
            'label' => 'Payroll runs',
            'hint' => 'Approving a run locks it and freezes the payslips.',
            'amount' => true,
            'amount_label' => 'total gross pay',
            'line_manager' => false,
            'default' => [['label' => 'Approval', 'approver' => 'admin']],
        ],
        'leave' => [
            'label' => 'Leave requests',
            'hint' => 'Approved days come off the employee\'s leave balance.',
            'amount' => false,
            'line_manager' => true,
            'default' => [['label' => 'Approval', 'approver' => 'staff']],
        ],
        'loan' => [
            'label' => 'Loans & advances',
            'hint' => 'Once approved, instalments are deducted in payroll.',
            'amount' => true,
            'amount_label' => 'amount borrowed',
            'line_manager' => true,
            'default' => [['label' => 'Approval', 'approver' => 'admin']],
        ],
        'bank_change' => [
            'label' => 'Bank & payment detail changes',
            'hint' => 'The person who asked for a change can never approve it.',
            'amount' => false,
            'line_manager' => true,
            'default' => [['label' => 'Approval', 'approver' => 'admin']],
        ],
        'contractor_payment' => [
            'label' => 'Contractor payments',
            'hint' => 'Approved payments can then be marked as paid.',
            'amount' => true,
            'amount_label' => 'gross payment',
            'line_manager' => false,
            'default' => [['label' => 'Approval', 'approver' => 'admin']],
        ],
    ],

    'approvers' => [
        'line_manager' => 'Line manager',
        'hr_manager' => 'HR Manager',
        'payroll_officer' => 'Payroll / Finance Officer',
        'approver' => 'Approver / Executive',
        'hr' => 'HR / Accountant (Combined)',
        'admin' => 'Admin (Director / MD)',
        'staff' => 'Any staff member',
        'org_role' => 'Custom org role',
        'users' => 'Specific people',
    ],

    'presets' => [
        'owner' => [
            'label' => 'Owner-managed',
            'size' => '1–10 staff',
            'hint' => 'The owner or director approves everything.',
            'chains' => [
                'payroll_run' => [['label' => 'Approval', 'approver' => 'admin']],
                'leave' => [['label' => 'Approval', 'approver' => 'admin']],
                'loan' => [['label' => 'Approval', 'approver' => 'admin']],
                'bank_change' => [['label' => 'Approval', 'approver' => 'admin']],
                'contractor_payment' => [['label' => 'Approval', 'approver' => 'admin']],
            ],
        ],
        'small' => [
            'label' => 'Small team',
            'size' => '10–50 staff',
            'hint' => 'HR handles leave; money needs an Admin.',
            'chains' => [
                'payroll_run' => [['label' => 'Approval', 'approver' => 'admin']],
                'leave' => [['label' => 'HR approval', 'approver' => 'hr']],
                'loan' => [['label' => 'HR check', 'approver' => 'hr'], ['label' => 'Admin approval', 'approver' => 'admin']],
                'bank_change' => [['label' => 'Approval', 'approver' => 'admin']],
                'contractor_payment' => [['label' => 'Approval', 'approver' => 'admin']],
            ],
        ],
        'medium' => [
            'label' => 'Medium company',
            'size' => '50–250 staff',
            'hint' => 'Line managers first, then HR; large amounts go to an Admin.',
            'chains' => [
                'payroll_run' => [['label' => 'HR / Accounts review', 'approver' => 'hr'], ['label' => 'Admin sign-off', 'approver' => 'admin']],
                'leave' => [['label' => 'Line manager', 'approver' => 'line_manager'], ['label' => 'HR approval', 'approver' => 'hr']],
                'loan' => [
                    ['label' => 'Line manager', 'approver' => 'line_manager'],
                    ['label' => 'HR check', 'approver' => 'hr'],
                    ['label' => 'Admin approval', 'approver' => 'admin', 'min_amount' => 10000],
                ],
                'bank_change' => [['label' => 'HR check', 'approver' => 'hr'], ['label' => 'Admin approval', 'approver' => 'admin']],
                'contractor_payment' => [['label' => 'Accounts check', 'approver' => 'hr'], ['label' => 'Admin approval', 'approver' => 'admin', 'min_amount' => 20000]],
            ],
        ],
        'large' => [
            'label' => 'Large organisation',
            'size' => '250+ staff',
            'hint' => 'Separate finance and director sign-off. Choose the named people after applying.',
            'chains' => [
                'payroll_run' => [
                    ['label' => 'Payroll officer review', 'approver' => 'hr'],
                    ['label' => 'Finance Manager', 'approver' => 'admin'],
                    ['label' => 'MD / CFO sign-off', 'approver' => 'admin', 'min_amount' => 500000],
                ],
                'leave' => [['label' => 'Line manager', 'approver' => 'line_manager'], ['label' => 'HR approval', 'approver' => 'hr']],
                'loan' => [
                    ['label' => 'Line manager', 'approver' => 'line_manager'],
                    ['label' => 'HR check', 'approver' => 'hr'],
                    ['label' => 'Director approval', 'approver' => 'admin', 'min_amount' => 25000],
                ],
                'bank_change' => [['label' => 'HR check', 'approver' => 'hr'], ['label' => 'Finance approval', 'approver' => 'admin']],
                'contractor_payment' => [['label' => 'Finance check', 'approver' => 'hr'], ['label' => 'Director approval', 'approver' => 'admin', 'min_amount' => 50000]],
            ],
        ],
    ],
];
