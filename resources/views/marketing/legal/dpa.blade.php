@extends('layouts.marketing')
@section('title', 'Data Processing Agreement (DPA) — ZamSmart Payroll')
@section('description', 'Standard Data Processing Agreement terms between Zambian Employers (Data Controllers) and ZamSmart Payroll (Data Processor).')

@section('content')
@component('partials.marketing.legal-shell', [
    'legalKey' => 'dpa',
    'pageTitle' => 'Data Processing',
    'pageSubtitle' => 'Agreement.',
    'pageIntro' => 'Our standard Data Processor commitments to Employers under the Zambia Data Protection Act No. 3 of 2021.',
])
    <section class="space-y-3">
        <h2 class="text-2xl font-bold text-navy-900">1. Parties & Scope</h2>
        <p>This Data Processing Agreement ("DPA") forms part of the <a href="{{ route('legal.terms') }}" class="font-semibold text-navy-900 underline hover:text-accent">Terms & Conditions</a> between the verified <strong>Employer</strong> ("Data Controller") and <strong>ZamSmart Payroll</strong> ("Data Processor"). It governs the processing of employee personal data uploaded or generated within the Employer's workspace.</p>
    </section>

    <section class="space-y-3">
        <h2 class="text-2xl font-bold text-navy-900">2. Subject Matter & Categories of Data</h2>
        <ul class="list-disc pl-5 space-y-2">
            <li><strong>Data Subjects:</strong> Current, former, and onboarding employees, contractors, and authorized HR/Finance users of the Employer.</li>
            <li><strong>Categories of Data:</strong> Identification details (NRC, TPIN, NAPSA SSN, NHIMA), contact details, employment contracts, earnings, statutory & voluntary deductions, leave records, bank/mobile money details, and HR-requested verification documents.</li>
            <li><strong>Processing Activities:</strong> Automated payroll calculation, anomaly detection, PDF payslip & P9 generation, CSV statutory export generation, secure storage, and Employer-initiated payslip dispatch.</li>
        </ul>
    </section>

    <section class="space-y-3">
        <h2 class="text-2xl font-bold text-navy-900">3. Processor Obligations</h2>
        <p>ZamSmart Payroll commits to:</p>
        <ul class="list-disc pl-5 space-y-2">
            <li>Process employee personal data solely on the documented instructions of the Employer as executed through the Platform.</li>
            <li>Maintain strict logical tenant isolation and enforce zero operational visibility for ZamSmart Super Administrators.</li>
            <li>Implement appropriate technical and organizational security measures as detailed in our <a href="{{ route('legal.data-policy') }}" class="font-semibold text-navy-900 underline hover:text-accent">Data & Security Policy</a>.</li>
            <li>Assist the Employer in responding to data subject access, correction, or deletion requests under the Zambia Data Protection Act No. 3 of 2021.</li>
            <li>Notify the Employer without undue delay upon becoming aware of any personal data breach affecting their workspace.</li>
        </ul>
    </section>

    <section class="space-y-3">
        <h2 class="text-2xl font-bold text-navy-900">4. Data Export & Deletion on Termination</h2>
        <p>Upon termination of an Employer's account, the Employer may export all payroll registers, payslips, P9 summaries, and uploaded documents prior to account closure. Following the agreed retention window, ZamSmart will securely delete or anonymize the Employer's operational data unless retention is required by Zambian law.</p>
    </section>
@endcomponent
@endsection
