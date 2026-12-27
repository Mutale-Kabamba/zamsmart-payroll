<?php

return [
    // Load balancer / CDN in front of the app ('*' on Laravel Cloud). Applied in bootstrap/app.php.
    'trusted_proxies' => env('TRUSTED_PROXIES'),

    'two_factor' => [
        // Super Admin and employer Admin / HR must use an authenticator app. Employees may opt in.
        'enforce' => (bool) env('TWO_FACTOR_ENFORCED', true),
        'issuer' => env('TWO_FACTOR_ISSUER', 'ZamSmart Payroll'),
        'required_roles' => ['super_admin', 'admin', 'hr'],
        // How long the code screen waits after the password was accepted.
        'challenge_minutes' => 5,
    ],
];
