@extends('layouts.marketing')
@section('title', 'Terms & Conditions — ZamSmart Payroll')
@section('description', 'Terms and Conditions governing use of the ZamSmart Payroll platform in the Republic of Zambia.')

@section('content')
@component('partials.marketing.legal-shell', [
    'legalKey' => 'terms',
    'pageTitle' => 'Terms &',
    'pageSubtitle' => 'Conditions.',
    'pageIntro' => 'The rules, responsibilities, and service terms governing your use of the ZamSmart Payroll platform.',
])
    <section class="space-y-3">
        <h2 class="text-2xl font-bold text-navy-900">1. Acceptance of Terms</h2>
        <p>By registering an employer account, accessing the Employee Self-Service Portal, or using any part of <strong>ZamSmart Payroll</strong> ("the Platform"), you agree to be bound by these Terms & Conditions ("Terms"). If you are accepting these Terms on behalf of a company or organization ("Employer"), you confirm that you are authorized to bind that organization.</p>
    </section>

    <section class="space-y-3">
        <h2 class="text-2xl font-bold text-navy-900">2. Description of Service</h2>
        <p>ZamSmart Payroll provides cloud-based payroll calculation, payslip generation, statutory export preparation (ZRA PAYE, NAPSA, NHIMA, SDL, WCFCB), leave tracking, and employee document management tools designed for Zambian employers and their staff.</p>
        <div class="border-l-4 border-accent bg-sky-50 p-4 text-sm text-slate-700">
            <strong>Important Compliance Notice:</strong> ZamSmart Payroll is a software calculation and workflow tool — it is <strong>not</strong> a licensed accounting firm, tax advisor, or law firm. While we maintain versioned Zambian statutory rule templates, the Employer remains solely responsible for reviewing payroll calculations, filing returns accurately and on time with ZRA, NAPSA, NHIMA, and other authorities, and ensuring compliance with the Employment Code Act No. 3 of 2019.
        </div>
    </section>

    <section class="space-y-3">
        <h2 class="text-2xl font-bold text-navy-900">3. Employer Registration & Verification</h2>
        <ul class="list-disc pl-5 space-y-2">
            <li>Employers may sign up directly or be onboarded by a ZamSmart Super Administrator.</li>
            <li>All new employer accounts are subject to verification (including company registration details, ZRA TPIN, and contact verification) before operational payroll features are activated.</li>
            <li>You agree to provide accurate, complete, and up-to-date registration details and to keep login credentials strictly confidential.</li>
            <li>ZamSmart reserves the right to decline, suspend, or terminate accounts that fail verification, provide falsified registration details, or violate applicable law.</li>
        </ul>
    </section>

    <section class="space-y-3">
        <h2 class="text-2xl font-bold text-navy-900">4. Employer Responsibilities</h2>
        <p>As an Employer using the Platform, you are responsible for:</p>
        <ul class="list-disc pl-5 space-y-2">
            <li>Maintaining accurate employee records, contracts, statutory identifiers (NRC, TPIN, NAPSA SSN, NHIMA number), and banking details.</li>
            <li>Obtaining written employee consent for all voluntary / non-statutory deductions as required under <strong>Section 68 of the Employment Code Act No. 3 of 2019</strong>.</li>
            <li>Reviewing all smart anomaly flags and approving each payroll run before disbursing funds or submitting statutory returns.</li>
            <li>Managing user access for your HR/Finance administrators and revoking access promptly when staff leave your organization.</li>
        </ul>
    </section>

    <section class="space-y-3">
        <h2 class="text-2xl font-bold text-navy-900">5. Strict Operational Privacy</h2>
        <p>ZamSmart Platform Super Administrators manage employer onboarding, verification, and platform-level statutory templates, and <strong>do not access or view employer operational data</strong> (including employee lists, salaries, payslips, bank details, or uploaded employee documents). Full details are set out in our <a href="{{ route('legal.data-policy') }}" class="font-semibold text-navy-900 underline hover:text-accent">Data & Security Policy</a>.</p>
    </section>

    <section class="space-y-3">
        <h2 class="text-2xl font-bold text-navy-900">6. Acceptable Use</h2>
        <p>You agree not to: (a) attempt to access another employer's workspace or data; (b) upload unlawful, malicious, or fraudulent documents; (c) reverse-engineer, scrape, or disrupt the Platform; or (d) use the Platform for payroll fraud or money laundering.</p>
    </section>

    <section class="space-y-3">
        <h2 class="text-2xl font-bold text-navy-900">7. Intellectual Property & Your Data</h2>
        <p>ZamSmart retains all intellectual property rights in the Platform software, design, and documentation. You retain <strong>100% ownership</strong> of all company records, employee data, payroll registers, payslips, and documents you enter or upload.</p>
    </section>

    <section class="space-y-3">
        <h2 class="text-2xl font-bold text-navy-900">8. Limitation of Liability</h2>
        <p>To the maximum extent permitted by the laws of the Republic of Zambia, ZamSmart Payroll is provided on an "as-is" and "as-available" basis. ZamSmart shall not be liable for indirect, incidental, or consequential damages, including ZRA/NAPSA/NHIMA late-filing penalties arising from unreviewed employer inputs, incorrect statutory rates configured by the Employer, or missed payment deadlines.</p>
    </section>

    <section class="space-y-3">
        <h2 class="text-2xl font-bold text-navy-900">9. Governing Law & Disputes</h2>
        <p>These Terms are governed by and construed in accordance with the <strong>laws of the Republic of Zambia</strong>. Any disputes arising from these Terms shall be subject to the jurisdiction of the courts of the Republic of Zambia.</p>
    </section>
@endcomponent
@endsection
