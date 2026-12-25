@extends('layouts.marketing')
@section('title', 'Data & Security Policy — ZamSmart Payroll')
@section('description', 'How ZamSmart Payroll isolates tenant data, secures private payslips and documents, and enforces zero-visibility platform governance.')

@section('content')
@component('partials.marketing.legal-shell', [
    'legalKey' => 'data-policy',
    'pageTitle' => 'Data & Security',
    'pageSubtitle' => 'Policy.',
    'pageIntro' => 'Our architectural safeguards for tenant isolation, private document storage, audit trails, and zero-visibility platform governance.',
])
    <section class="space-y-3">
        <h2 class="text-2xl font-bold text-navy-900">1. Multi-Tenant Data Isolation</h2>
        <p>Every employer workspace on ZamSmart Payroll is logically isolated at the application and database query level by a strict company boundary. Employer HR/Admin accounts and Employee Self-Service accounts can only read, modify, or download records belonging to their own verified company.</p>
    </section>

    <section class="space-y-3">
        <h2 class="text-2xl font-bold text-navy-900">2. Zero-Visibility Super Admin Governance</h2>
        <div class="border-l-4 border-accent bg-sky-50 p-4 text-sm text-slate-700">
            <strong>Strict Privacy Boundary:</strong> ZamSmart Super Administrators are restricted to employer verification, onboarding, account status management, and global statutory rule maintenance. Super Administrators <strong>cannot view, list, or download</strong> any employer's staff records, salaries, payroll runs, payslips, leave requests, or employee documents.
        </div>
    </section>

    <section class="space-y-3">
        <h2 class="text-2xl font-bold text-navy-900">3. Private File Storage & Controlled Access</h2>
        <ul class="list-disc pl-5 space-y-2">
            <li><strong>No Public Exposure:</strong> Generated PDF payslips, P9 tax certificates, and uploaded employee documents (NRCs, TPINs, contracts, clearances) are stored exclusively on private, non-web-accessible storage disks — never inside public folders.</li>
            <li><strong>Authenticated Downloads:</strong> Every file download verifies the user's session, role, and company ownership before streaming the file.</li>
            <li><strong>Time-Limited Signed Links:</strong> When HR dispatches a payslip link via WhatsApp, the link uses a cryptographically signed URL that automatically expires after <strong>14 days</strong>.</li>
        </ul>
    </section>

    <section class="space-y-3">
        <h2 class="text-2xl font-bold text-navy-900">4. Immutable Payroll Records & Audit Trails</h2>
        <ul class="list-disc pl-5 space-y-2">
            <li>Once an Employer approves a payroll run, the run is <strong>permanently locked</strong> and an immutable payslip snapshot is frozen alongside the exact statutory rule version applied.</li>
            <li>Smart compliance and anomaly resolutions record the resolving administrator, timestamp, and written audit note.</li>
            <li>Document review actions record the reviewer, decision (approved/rejected), timestamp, and feedback notes.</li>
        </ul>
    </section>

    <section class="space-y-3">
        <h2 class="text-2xl font-bold text-navy-900">5. Application & Transport Security</h2>
        <ul class="list-disc pl-5 space-y-2">
            <li>Passwords are stored exclusively using strong one-way cryptographic hashing (bcrypt/Argon2).</li>
            <li>All state-changing forms and API requests are protected against Cross-Site Request Forgery (CSRF) and SQL injection via parameterized queries.</li>
            <li>Role-based middleware enforces strict separation between Super Admin, Employer Admin, and Employee Portal endpoints.</li>
        </ul>
    </section>

    <section class="space-y-3">
        <h2 class="text-2xl font-bold text-navy-900">6. Incident Response & Breach Notification</h2>
        <p>In the event of a confirmed security incident affecting personal data, ZamSmart will promptly investigate, contain the impact, notify affected Employers without undue delay, and support required notifications to the <strong>Office of the Data Protection Commissioner (Zambia)</strong> in accordance with the Data Protection Act No. 3 of 2021.</p>
    </section>
@endcomponent
@endsection
