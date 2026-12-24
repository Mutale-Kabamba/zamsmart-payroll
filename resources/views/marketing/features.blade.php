@extends('layouts.marketing')

@section('title', 'Features — ZamSmart Payroll')
@section('description', 'Statutory calculations, anomaly detection, payslip delivery, employee self-service, document management and statutory exports, built for Zambian employers.')

@php
    $sections = [
        ['id' => 'calculations', 'label' => 'Calculations'],
        ['id' => 'components', 'label' => 'Pay components'],
        ['id' => 'anomalies', 'label' => 'Anomaly detection'],
        ['id' => 'payslips', 'label' => 'Payslips'],
        ['id' => 'self-service', 'label' => 'Self-service'],
        ['id' => 'documents', 'label' => 'Documents'],
        ['id' => 'exports', 'label' => 'Exports'],
    ];

    $earnings = ['Housing Allowance', 'Transport Allowance', 'Acting Allowance', 'Performance Bonus', 'Sales Commission', 'Meal / Lunch Allowance', 'Airtime & Data Allowance', 'Field / Subsistence Allowance', 'Fuel / Mileage Reimbursement', 'Leave Days Commutation', 'Arrears / Back Pay'];
    $deductions = ['Salary Advance Recovery', 'Staff Loan Repayment', 'Staff Savings / Co-op (SACCOS)', 'Trade Union Dues', 'Private Medical Aid', 'Funeral / Welfare Scheme', 'Loss / Damage Recovery'];

    $checks = [
        ['blocker', 'Zero or negative net pay', 'Stops a run where deductions wipe out an employee\'s pay.'],
        ['blocker', 'Below statutory minimum wage', 'Compares basic pay with the minimum wage for the employee\'s job category.'],
        ['blocker', 'Duplicate bank or mobile-money account', 'Flags two employees paid into the same account, a common fraud signal.'],
        ['warning', 'Missing ECA s.68 consent', 'Voluntary deductions without signed written consent from the employee.'],
        ['warning', 'Deductions above 35% of gross', 'Voluntary deductions taking an unusually large share of pay.'],
        ['warning', 'Net pay variance over 15%', 'A big jump or drop compared with the last approved run.'],
        ['warning', 'Overtime spike', 'More than 40 overtime hours in the month.'],
        ['warning', 'Missing statutory IDs', 'No TPIN, NAPSA SSN or NHIMA number on file for returns.'],
        ['info', 'Fixed-term contract ending', 'Contract ends within 30 days, a reminder to prepare gratuity and leave payout.'],
    ];

    $severityStyles = [
        'blocker' => 'bg-rose-50 text-rose-700 border-rose-200',
        'warning' => 'bg-amber-50 text-amber-700 border-amber-200',
        'info'    => 'bg-sky-50 text-sky-700 border-sky-200',
    ];

    $documents = ['National Registration Card (NRC)', 'ZRA TPIN Certificate', 'NAPSA Social Security Card', 'NHIMA Membership Card', 'Signed Employment Contract', 'Bank / Mobile Money Account Details', 'ECA s.68 Voluntary Deduction Consent', 'Academic & Professional Certificates', 'Work Permit / Driving Licence'];

    $exports = [
        ['ZRA PAYE return', 'TPIN, gross pay, taxable pay and PAYE deducted per employee.'],
        ['NAPSA return', 'SSN, insurable earnings and employee and employer contributions.'],
        ['NHIMA return', 'Membership number, basic pay and employee and employer contributions.'],
        ['Bank payment batch', 'Account details and net pay for bank or mobile-money disbursement.'],
    ];
@endphp

@section('content')
    @include('partials.marketing.page-hero', [
        'eyebrow' => 'Features',
        'title' => 'Every Feature',
        'subtitle' => 'Built for Zambian Payroll',
        'intro' => 'From the first calculation to the last payslip, ZamSmart covers the full payroll cycle for HR teams, with a self-service portal for every employee.',
    ])

    {{-- Section jump bar --}}
    <div class="sticky top-0 z-30 bg-white/95 backdrop-blur border-b border-slate-200">
        <div class="max-w-7xl mx-auto px-6 lg:px-12 flex gap-8 overflow-x-auto text-sm font-semibold text-slate-500 whitespace-nowrap">
            @foreach($sections as $s)
                <a href="#{{ $s['id'] }}" class="py-4 border-b-2 border-transparent hover:text-navy-900 hover:border-accent transition">{{ $s['label'] }}</a>
            @endforeach
        </div>
    </div>

    {{-- 1. Calculations --}}
    <section id="calculations" class="scroll-mt-16 bg-white">
        <div class="max-w-7xl mx-auto px-6 lg:px-12 py-24 grid lg:grid-cols-2 gap-16 items-center">
            <div>
                <p class="flex items-center gap-3 text-sm font-semibold uppercase tracking-widest text-accent"><span class="h-3 w-3 bg-accent"></span> Calculation engine</p>
                <h2 class="mt-4 text-4xl font-bold tracking-tight text-navy-900">Statutory deductions, <span class="font-light text-accent">calculated for you.</span></h2>
                <p class="mt-4 text-lg text-slate-600 leading-relaxed">Every payslip is worked out from a versioned set of statutory rules, so past runs always reflect the rates that applied at the time.</p>
                <ul class="mt-8 space-y-4">
                    @foreach([
                        ['Progressive PAYE', 'Taxable pay is run through each ZRA tax band in turn.'],
                        ['NAPSA with ceiling', 'Employee and employer contributions, capped at the insurable earnings ceiling.'],
                        ['NHIMA', 'Employee and employer contributions on basic salary.'],
                        ['Overtime', 'Normal and public-holiday overtime at configurable multipliers of the hourly rate.'],
                        ['Pro-rata pay', 'Partial months for new starters and leavers, applied only to the components you choose.'],
                        ['Gratuity accrual', 'Tracked automatically for fixed-term contracts at the contract\'s gratuity rate.'],
                    ] as [$t, $b])
                        <li class="flex gap-4">
                            <span class="mt-1.5 h-2.5 w-2.5 shrink-0 bg-accent"></span>
                            <div><p class="font-semibold text-navy-900">{{ $t }}</p><p class="text-slate-600">{{ $b }}</p></div>
                        </li>
                    @endforeach
                </ul>
            </div>
            <div class="relative">
                <div class="absolute -inset-4 bg-gradient-to-br from-accent/20 to-transparent clip-shard-b"></div>
                <div class="relative bg-navy-900 text-white p-8 shadow-2xl shadow-navy-900/30">
                    <p class="text-xs uppercase tracking-widest text-accent-light">PAYE breakdown · K 15,000 taxable</p>
                    <table class="mt-6 w-full text-[15px] tabular-nums">
                        <thead class="text-left text-white/50 text-xs uppercase tracking-wider">
                            <tr><th class="pb-3 font-semibold">Band</th><th class="pb-3 font-semibold">Rate</th><th class="pb-3 font-semibold text-right">Tax</th></tr>
                        </thead>
                        <tbody class="divide-y divide-white/10">
                            <tr><td class="py-3">K 0 – 5,100</td><td>0%</td><td class="text-right">K 0.00</td></tr>
                            <tr><td class="py-3">K 5,100 – 7,100</td><td>20%</td><td class="text-right">K 400.00</td></tr>
                            <tr><td class="py-3">K 7,100 – 9,200</td><td>30%</td><td class="text-right">K 630.00</td></tr>
                            <tr><td class="py-3">Above K 9,200</td><td>37%</td><td class="text-right">K 2,146.00</td></tr>
                        </tbody>
                    </table>
                    <div class="mt-4 flex justify-between items-baseline border-t-2 border-accent pt-4">
                        <span class="font-semibold text-accent-light uppercase tracking-wider text-sm">Total PAYE</span>
                        <span class="text-3xl font-bold tabular-nums">K 3,176.00</span>
                    </div>
                    <p class="mt-4 text-xs text-white/50">Example using the default 2025/2026 bands. <a href="{{ route('compliance') }}" class="underline hover:text-accent">See current rates</a>.</p>
                </div>
            </div>
        </div>
    </section>

    {{-- 2. Pay components --}}
    <section id="components" class="scroll-mt-16 bg-slate-50 border-y border-slate-200">
        <div class="max-w-7xl mx-auto px-6 lg:px-12 py-24">
            <div class="max-w-3xl">
                <p class="flex items-center gap-3 text-sm font-semibold uppercase tracking-widest text-accent"><span class="h-3 w-3 bg-accent"></span> Pay components</p>
                <h2 class="mt-4 text-4xl font-bold tracking-tight text-navy-900">Allowances and deductions, <span class="font-light text-accent">set up once.</span></h2>
                <p class="mt-4 text-lg text-slate-600 leading-relaxed">Start with a ready-made catalogue of common Zambian pay items, switch them on or off, and add your own. Each component can be a fixed amount, a percentage of basic pay, or a rate multiplied by a quantity such as days in the field.</p>
            </div>
            <div class="mt-12 grid lg:grid-cols-2 gap-8">
                <div class="bg-white border border-slate-200 p-8">
                    <div class="flex items-center justify-between">
                        <h3 class="text-xl font-semibold text-navy-900">Earnings</h3>
                        <span class="text-sm text-slate-500">{{ count($earnings) }} built in</span>
                    </div>
                    <div class="mt-6 flex flex-wrap gap-2">
                        @foreach($earnings as $e)
                            <span class="border border-slate-200 bg-slate-50 px-3 py-1.5 text-sm text-slate-700">{{ $e }}</span>
                        @endforeach
                    </div>
                    <p class="mt-6 text-sm text-slate-500">Mark each earning as taxable or non-taxable, and choose whether it is pro-rated for partial months.</p>
                </div>
                <div class="bg-white border border-slate-200 p-8">
                    <div class="flex items-center justify-between">
                        <h3 class="text-xl font-semibold text-navy-900">Voluntary deductions</h3>
                        <span class="text-sm text-slate-500">{{ count($deductions) }} built in</span>
                    </div>
                    <div class="mt-6 flex flex-wrap gap-2">
                        @foreach($deductions as $d)
                            <span class="border border-slate-200 bg-slate-50 px-3 py-1.5 text-sm text-slate-700">{{ $d }}</span>
                        @endforeach
                    </div>
                    <p class="mt-6 text-sm text-slate-500">Deductions can require signed employee consent, in line with section 68 of the Employment Code Act.</p>
                </div>
            </div>
        </div>
    </section>

    {{-- 3. Anomaly detection --}}
    <section id="anomalies" class="scroll-mt-16 relative overflow-hidden bg-gradient-to-br from-navy-900 via-navy-800 to-navy-950 text-white">
        <div class="pointer-events-none absolute right-[8%] top-0 h-full w-64 bg-gradient-to-b from-accent/20 to-transparent clip-shard-b"></div>
        <div class="relative max-w-7xl mx-auto px-6 lg:px-12 py-24">
            <div class="max-w-3xl">
                <p class="flex items-center gap-3 text-sm font-semibold uppercase tracking-widest text-accent"><span class="h-3 w-3 bg-accent"></span> Anomaly detection</p>
                <h2 class="mt-4 text-4xl font-bold tracking-tight">Nine checks on every run, <span class="font-light text-accent">before you approve.</span></h2>
                <p class="mt-4 text-lg text-white/75 leading-relaxed">Each draft run is scanned automatically. <strong class="text-white">Blockers</strong> must be resolved before the run can be approved; <strong class="text-white">warnings</strong> and <strong class="text-white">reminders</strong> are there for you to review and sign off.</p>
            </div>
            <div class="mt-12 grid sm:grid-cols-2 lg:grid-cols-3 gap-px bg-white/10 border border-white/10">
                @foreach($checks as [$sev, $title, $body])
                    <div class="bg-navy-900/80 p-6">
                        <span class="inline-block border px-2 py-0.5 text-xs font-semibold uppercase tracking-wider {{ $severityStyles[$sev] }}">{{ $sev === 'info' ? 'Reminder' : ucfirst($sev) }}</span>
                        <h3 class="mt-4 text-lg font-semibold">{{ $title }}</h3>
                        <p class="mt-1 text-white/70 leading-relaxed">{{ $body }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- 4. Payslips --}}
    <section id="payslips" class="scroll-mt-16 bg-white">
        <div class="max-w-7xl mx-auto px-6 lg:px-12 py-24 grid lg:grid-cols-2 gap-16 items-center">
            <div class="order-2 lg:order-1 relative flex justify-center">
                <div class="absolute inset-0 bg-gradient-to-tr from-accent/15 to-transparent clip-shard-b"></div>
                <div class="relative w-72 bg-navy-950 p-3 shadow-2xl">
                    <div class="bg-[#e9f1fb] p-4 space-y-3">
                        <p class="text-center text-[11px] uppercase tracking-widest text-slate-400">WhatsApp</p>
                        <div class="ml-auto max-w-[85%] bg-white p-3 text-sm text-slate-700 shadow-sm">
                            Hi Mwansa, your payslip for this month is ready. Download it here:
                            <span class="mt-2 block truncate text-accent underline">zamsmart.app/payslips/signed/…</span>
                        </div>
                        <div class="ml-auto max-w-[85%] flex items-center gap-3 bg-white p-3 shadow-sm">
                            <span class="flex h-10 w-8 items-center justify-center bg-rose-500 text-[10px] font-bold text-white">PDF</span>
                            <div class="text-xs"><p class="font-semibold text-navy-900">Payslip.pdf</p><p class="text-slate-400">Link valid for 14 days</p></div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="order-1 lg:order-2">
                <p class="flex items-center gap-3 text-sm font-semibold uppercase tracking-widest text-accent"><span class="h-3 w-3 bg-accent"></span> Payslip delivery</p>
                <h2 class="mt-4 text-4xl font-bold tracking-tight text-navy-900">Payslips where your team <span class="font-light text-accent">actually reads them.</span></h2>
                <p class="mt-4 text-lg text-slate-600 leading-relaxed">Professional PDF payslips with your company details and every earning and deduction itemised.</p>
                <div class="mt-8 grid sm:grid-cols-2 gap-6">
                    @foreach([
                        ['Bulk email', 'Send every payslip in a run with one click, or resend to a single employee.'],
                        ['WhatsApp links', 'Share a secure, signed download link that expires after 14 days. No app or login needed.'],
                        ['Portal download', 'Employees can download any past payslip from their self-service portal.'],
                        ['Year-to-date totals', 'Each payslip shows running year-to-date figures alongside the current month.'],
                    ] as [$t, $b])
                        <div class="border-t-2 border-accent pt-4">
                            <p class="font-semibold text-navy-900">{{ $t }}</p>
                            <p class="mt-1 text-slate-600">{{ $b }}</p>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    {{-- 5. Self-service --}}
    <section id="self-service" class="scroll-mt-16 bg-slate-50 border-y border-slate-200">
        <div class="max-w-7xl mx-auto px-6 lg:px-12 py-24">
            <div class="max-w-3xl">
                <p class="flex items-center gap-3 text-sm font-semibold uppercase tracking-widest text-accent"><span class="h-3 w-3 bg-accent"></span> Employee self-service</p>
                <h2 class="mt-4 text-4xl font-bold tracking-tight text-navy-900">Fewer questions for HR. <span class="font-light text-accent">More answers for staff.</span></h2>
                <p class="mt-4 text-lg text-slate-600 leading-relaxed">Every employee gets their own portal login to handle the everyday tasks that usually land on HR's desk.</p>
            </div>
            <div class="mt-12 grid sm:grid-cols-2 lg:grid-cols-4 gap-6">
                @foreach([
                    ['Payslips', 'View and download every payslip once a run is approved.', 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z'],
                    ['P9 tax forms', 'Download an annual P9 summary for any tax year.', 'M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z'],
                    ['Leave requests', 'Apply for annual, sick, maternity, paternity, compassionate or unpaid leave and track the balance.', 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z'],
                    ['Document uploads', 'Upload requested documents straight from the portal.', 'M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12'],
                ] as [$t, $b, $icon])
                    <div class="bg-white border border-slate-200 p-6">
                        <span class="inline-flex h-12 w-12 items-center justify-center bg-accent text-white">
                            <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}"/></svg>
                        </span>
                        <h3 class="mt-5 text-lg font-semibold text-navy-900">{{ $t }}</h3>
                        <p class="mt-1 text-slate-600 leading-relaxed">{{ $b }}</p>
                    </div>
                @endforeach
            </div>
            <p class="mt-8 text-slate-600">Approved annual leave is deducted from the employee's balance automatically, and balances accrue with each approved payroll run at the configured monthly rate.</p>
        </div>
    </section>

    {{-- 6. Documents --}}
    <section id="documents" class="scroll-mt-16 bg-white">
        <div class="max-w-7xl mx-auto px-6 lg:px-12 py-24 grid lg:grid-cols-2 gap-16 items-start">
            <div>
                <p class="flex items-center gap-3 text-sm font-semibold uppercase tracking-widest text-accent"><span class="h-3 w-3 bg-accent"></span> Document management</p>
                <h2 class="mt-4 text-4xl font-bold tracking-tight text-navy-900">Every employee file, <span class="font-light text-accent">complete and current.</span></h2>
                <p class="mt-4 text-lg text-slate-600 leading-relaxed">Decide which documents each employee must provide, request them by email, and keep track of what's missing, pending review or about to expire.</p>
                <ol class="mt-8 space-y-6">
                    @foreach([
                        ['Request', 'Ask one employee or many at once. They receive an email and see the request in their portal.'],
                        ['Upload', 'Employees upload from the portal, or HR uploads on their behalf.'],
                        ['Review', 'Approve or reject each document, with a note explaining what needs to change.'],
                        ['Track expiry', 'Documents such as work permits are flagged 30 days before they expire.'],
                    ] as $i => [$t, $b])
                        <li class="flex gap-5">
                            <span class="text-3xl font-light text-accent tabular-nums leading-none">0{{ $i + 1 }}</span>
                            <div><p class="font-semibold text-navy-900">{{ $t }}</p><p class="text-slate-600">{{ $b }}</p></div>
                        </li>
                    @endforeach
                </ol>
            </div>
            <div class="bg-slate-50 border border-slate-200 p-8">
                <h3 class="text-lg font-semibold text-navy-900">Default document checklist</h3>
                <ul class="mt-6 divide-y divide-slate-200">
                    @foreach($documents as $i => $doc)
                        <li class="flex items-center justify-between py-3">
                            <span class="text-slate-700">{{ $doc }}</span>
                            <span class="text-xs font-semibold uppercase tracking-wider {{ $i < 6 ? 'text-accent' : 'text-slate-400' }}">{{ $i < 6 ? 'Required' : 'Optional' }}</span>
                        </li>
                    @endforeach
                </ul>
                <p class="mt-4 text-sm text-slate-500">Add your own requirements and choose which are mandatory.</p>
            </div>
        </div>
    </section>

    {{-- 7. Exports --}}
    <section id="exports" class="scroll-mt-16 bg-slate-50 border-t border-slate-200">
        <div class="max-w-7xl mx-auto px-6 lg:px-12 py-24">
            <div class="max-w-3xl">
                <p class="flex items-center gap-3 text-sm font-semibold uppercase tracking-widest text-accent"><span class="h-3 w-3 bg-accent"></span> Exports</p>
                <h2 class="mt-4 text-4xl font-bold tracking-tight text-navy-900">Returns and bank files, <span class="font-light text-accent">one click each.</span></h2>
                <p class="mt-4 text-lg text-slate-600 leading-relaxed">Download CSV files for every payroll run, ready to prepare your statutory returns and salary payments.</p>
            </div>
            <div class="mt-12 grid sm:grid-cols-2 lg:grid-cols-4 gap-6">
                @foreach($exports as [$t, $b])
                    <div class="border-l-4 border-accent bg-white p-6 shadow-sm">
                        <span class="text-xs font-semibold uppercase tracking-widest text-slate-400">CSV</span>
                        <h3 class="mt-2 text-lg font-semibold text-navy-900">{{ $t }}</h3>
                        <p class="mt-1 text-slate-600">{{ $b }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    @include('partials.marketing.cta', ['ctaSecondaryUrl' => route('how-it-works'), 'ctaSecondaryLabel' => 'How it Works'])
@endsection
