@extends('layouts.marketing')
@section('title', 'Privacy Policy — ZamSmart Payroll')
@section('description', 'How ZamSmart Payroll collects, uses, and protects personal data under the Zambia Data Protection Act No. 3 of 2021.')

@section('content')
@component('partials.marketing.legal-shell', [
    'legalKey' => 'privacy',
    'pageTitle' => 'Privacy',
    'pageSubtitle' => 'Policy.',
    'pageIntro' => 'How we collect, process, and safeguard personal information in alignment with the Zambia Data Protection Act No. 3 of 2021.',
])
    <section class="space-y-3">
        <h2 class="text-2xl font-bold text-navy-900">1. Our Privacy Commitment</h2>
        <p>ZamSmart Payroll respects the privacy of every employer, HR officer, accountant, and employee who uses our platform. This Privacy Policy explains how personal data is collected, used, stored, and protected in compliance with the <strong>Data Protection Act No. 3 of 2021 (Laws of Zambia)</strong>.</p>
    </section>

    <section class="space-y-3">
        <h2 class="text-2xl font-bold text-navy-900">2. Data Controller vs. Data Processor Roles</h2>
        <ul class="list-disc pl-5 space-y-2">
            <li><strong>For Employer Account & Verification Data:</strong> ZamSmart acts as the <em>Data Controller</em> for company registration details, administrator names, emails, and verification records.</li>
            <li><strong>For Employee Payroll & HR Data:</strong> Your Employer is the <em>Data Controller</em> and ZamSmart acts strictly as a <em>Data Processor</em> processing employee records solely on the Employer's instructions.</li>
        </ul>
    </section>

    <section class="space-y-3">
        <h2 class="text-2xl font-bold text-navy-900">3. Personal Data We Process</h2>
        <div class="grid sm:grid-cols-2 gap-px bg-slate-200 border border-slate-200">
            <div class="bg-slate-50 p-5">
                <p class="font-bold text-navy-900 text-sm uppercase tracking-wider">Employer Account Data</p>
                <p class="mt-2 text-sm text-slate-600">Company name, PACRA registration number, ZRA TPIN, NAPSA & NHIMA employer numbers, company address, bank details, and admin contact details.</p>
            </div>
            <div class="bg-slate-50 p-5">
                <p class="font-bold text-navy-900 text-sm uppercase tracking-wider">Employee Payroll & HR Data</p>
                <p class="mt-2 text-sm text-slate-600">Full name, staff number, NRC number, TPIN, NAPSA SSN, NHIMA number, email, WhatsApp phone, job title, salary/allowances, bank or mobile money account, leave history, and HR-requested documents.</p>
            </div>
        </div>
    </section>

    <section class="space-y-3">
        <h2 class="text-2xl font-bold text-navy-900">4. Lawful Basis & Purpose of Processing</h2>
        <p>Personal data is processed strictly for legitimate, specified purposes:</p>
        <ul class="list-disc pl-5 space-y-2">
            <li><strong>Contract Performance:</strong> Calculating salaries, overtime, gratuity accruals, leave balances, and delivering payslips.</li>
            <li><strong>Statutory & Legal Obligation:</strong> Preparing ZRA PAYE, NAPSA, NHIMA, SDL, WCFCB returns, and annual P9 tax certificates under Zambian law.</li>
            <li><strong>Employee Consent:</strong> Recording written consent for voluntary deductions (Employment Code Act Section 68) and processing HR document submissions.</li>
            <li><strong>Platform Security & Verification:</strong> Verifying new employer accounts, preventing duplicate-account fraud, and maintaining audit logs.</li>
        </ul>
    </section>

    <section class="space-y-3">
        <h2 class="text-2xl font-bold text-navy-900">5. Data Sharing & Confidentiality</h2>
        <p>We <strong>never sell, rent, or trade</strong> personal data to third parties or advertisers. Data is only shared when strictly necessary to deliver the service — such as dispatching payslip emails via configured mail servers or generating signed payslip download links initiated by your Employer — or when legally compelled by Zambian authorities.</p>
    </section>

    <section class="space-y-3">
        <h2 class="text-2xl font-bold text-navy-900">6. Data Retention</h2>
        <p>Payroll records, payslip snapshots, and statutory tax summaries are retained for as long as the Employer maintains an active account and in accordance with Zambian statutory tax and employment record-keeping requirements (typically a minimum of <strong>6 years</strong> under ZRA guidelines). Employers may export their records at any time.</p>
    </section>

    <section class="space-y-3">
        <h2 class="text-2xl font-bold text-navy-900">7. Your Rights Under Zambian Law</h2>
        <p>Under the Zambia Data Protection Act No. 3 of 2021, data subjects have the right to:</p>
        <ul class="list-disc pl-5 space-y-2">
            <li>Request access to their personal data held on the Platform.</li>
            <li>Request correction of inaccurate or incomplete personal information.</li>
            <li>Request deletion or restriction of processing where no overriding statutory retention obligation applies.</li>
            <li>Lodge a complaint with the <strong>Office of the Data Protection Commissioner (Republic of Zambia)</strong> if they believe their privacy rights have been infringed.</li>
        </ul>
        <p class="text-sm text-slate-600">Employees should direct access or correction requests to their Employer's HR/Admin team first, as the Employer is the Data Controller of their employment records.</p>
    </section>
@endcomponent
@endsection
