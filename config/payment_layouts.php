<?php

/*
 * Payout file layouts. Column orders follow the banks' and providers' bulk-upload templates as
 * commonly published; every bank can change its template, so confirm with your relationship
 * manager before the first live upload. "generic" works for any bank that accepts a CSV / Excel list.
 *
 * Field keys: staff_no, name, account, msisdn, bank, branch, sort_code, amount, reference, narration, currency, email.
 */
return [
    'generic' => [
        'label' => 'Any bank or provider (standard list)',
        'channel' => 'all',
        'columns' => [
            ['Staff No', 'staff_no'], ['Beneficiary Name', 'name'], ['Payment Method', 'method'], ['Bank / Provider', 'bank'],
            ['Branch', 'branch'], ['Sort Code', 'sort_code'], ['Account / Mobile No', 'account'], ['Amount (ZMW)', 'amount'], ['Reference', 'reference'],
        ],
    ],
    'zanaco' => [
        'label' => 'Zanaco bulk payments',
        'channel' => 'bank',
        'requires_sort_code' => true,
        'columns' => [
            ['Beneficiary Name', 'name'], ['Beneficiary Account', 'account'], ['Beneficiary Bank', 'bank'], ['Sort Code', 'sort_code'],
            ['Amount', 'amount'], ['Currency', 'currency'], ['Payment Reference', 'reference'], ['Narration', 'narration'],
        ],
    ],
    'stanbic' => [
        'label' => 'Stanbic Business Online',
        'channel' => 'bank',
        'requires_sort_code' => true,
        'columns' => [
            ['Beneficiary Reference', 'staff_no'], ['Beneficiary Name', 'name'], ['Branch Code', 'sort_code'], ['Account Number', 'account'],
            ['Amount', 'amount'], ['Own Reference', 'reference'], ['Beneficiary Statement Reference', 'narration'], ['Notification Email', 'email'],
        ],
    ],
    'fnb' => [
        'label' => 'FNB Online Banking (bulk)',
        'channel' => 'bank',
        'requires_sort_code' => true,
        'columns' => [
            ['Recipient Name', 'name'], ['Recipient Account', 'account'], ['Branch Code', 'sort_code'], ['Amount', 'amount'],
            ['My Statement Reference', 'reference'], ['Recipient Statement Reference', 'narration'],
        ],
    ],
    'absa' => [
        'label' => 'Absa (bulk EFT)',
        'channel' => 'bank',
        'requires_sort_code' => true,
        'columns' => [
            ['Account Holder', 'name'], ['Account Number', 'account'], ['Bank', 'bank'], ['Branch Code', 'sort_code'],
            ['Amount', 'amount'], ['Reference', 'narration'], ['Employee Number', 'staff_no'],
        ],
    ],
    'airtel' => [
        'label' => 'Airtel Money bulk payout',
        'channel' => 'mobile_money',
        'provider' => 'airtel',
        'columns' => [['MSISDN', 'msisdn'], ['Amount', 'amount'], ['Name', 'name'], ['Reference', 'reference']],
    ],
    'mtn' => [
        'label' => 'MTN MoMo bulk payment',
        'channel' => 'mobile_money',
        'provider' => 'mtn',
        'columns' => [['Recipient MSISDN', 'msisdn'], ['Amount', 'amount'], ['Currency', 'currency'], ['Recipient Name', 'name'], ['Narration', 'narration']],
    ],
];
