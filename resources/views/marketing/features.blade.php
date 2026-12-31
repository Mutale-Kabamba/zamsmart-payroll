@extends('layouts.marketing')

@section('title', cms('features.meta_title'))
@section('description', cms('features.meta_description'))

@php
    $sections = [
        ['id' => 'calculations', 'label' => 'Calculations'],
        ['id' => 'components', 'label' => 'Pay components'],
        ['id' => 'attendance', 'label' => 'Attendance'],
        ['id' => 'controls', 'label' => 'Loans & controls'],
        ['id' => 'anomalies', 'label' => 'Anomalies'],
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
        ['Bank & mobile-money payouts', 'Formatted payment files with pre-checks and duplicate-account warnings.'],
    ];
@endphp

@section('content')
    @include('partials.marketing.page-hero', [
        'eyebrow' => 'Features',
        'title' => cms('features.hero_title'),
        'subtitle' => cms('features.hero_subtitle'),
        'intro' => cms('features.hero_intro'),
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
                <div class="mt-8 grid sm:grid-cols-2 gap-px bg-sky-200 border border-sky-200">
                    @foreach([
                        ['ZRA', 'Progressive PAYE', 'Taxable pay is run through each ZRA tax band in turn.'],
                        ['5% + 5%', 'NAPSA with ceiling', 'Employee and employer contributions, capped at the insurable earnings ceiling.'],
                        ['1% + 1%', 'NHIMA', 'Employee and employer contributions on basic salary.'],
                        ['1.5x / 2x', 'Overtime', 'Normal and public-holiday overtime at configurable multipliers of the hourly rate.'],
                        ['Auto', 'Pro-rata pay', 'Partial months for new starters and leavers, applied only to the components you choose.'],
                        ['ECA', 'Gratuity accrual', 'Tracked automatically for fixed-term contracts at the contract\'s gratuity rate.'],
                    ] as [$tag, $t, $b])
                        <div class="group bg-sky-50 p-6 hover:bg-navy-900 transition-colors duration-300">
                            <span class="inline-block bg-accent text-white text-[11px] font-bold uppercase tracking-wider px-2.5 py-0.5">{{ $tag }}</span>
                            <h3 class="mt-3 text-lg font-semibold text-navy-900 group-hover:text-white transition">{{ $t }}</h3>
                            <p class="mt-1.5 text-sm text-slate-600 leading-relaxed group-hover:text-white/75 transition">{{ $b }}</p>
                        </div>
                    @endforeach
                </div>
            </div>
            <div class="relative">
                <div class="absolute -inset-4 bg-gradient-to-br from-accent/20 to-transparent clip-shard-b"></div>
                <div class="keep-left relative bg-navy-900 text-white p-5 sm:p-8 rounded-xl shadow-2xl shadow-navy-900/30" id="paye-calculator">
                    <div class="flex items-center justify-between gap-2">
                        <p class="text-xs uppercase tracking-widest text-accent-light">Interactive PAYE Calculator</p>
                        <span class="px-2 py-0.5 rounded bg-white/10 text-[10px] font-semibold uppercase tracking-wider text-accent-light">2025/2026 ZRA</span>
                    </div>

                    {{-- Taxable Pay Input + Presets --}}
                    <div class="mt-4">
                        <label for="paye-taxable-input" class="block text-xs text-white/70 mb-1.5">Monthly Taxable Pay (ZMW)</label>
                        <div class="relative flex items-center">
                            <span class="absolute left-3.5 text-sm font-bold text-accent-light">K</span>
                            <input id="paye-taxable-input" type="number" min="0" max="500000" step="100" value="15000"
                                class="w-full rounded-lg bg-white/10 border border-white/20 focus:border-accent focus:outline-none pl-8 pr-3 py-2 text-base font-bold text-white tabular-nums">
                        </div>
                        <input id="paye-taxable-range" type="range" min="0" max="60000" step="500" value="15000"
                            class="mt-2.5 w-full accent-[#4aa8ff] cursor-pointer">
                        <div class="mt-2 flex flex-wrap gap-1.5" style="justify-content: flex-start !important;">
                            @foreach([5000, 10000, 15000, 25000, 40000] as $preset)
                                <button type="button" data-paye-preset="{{ $preset }}"
                                    class="px-2 py-0.5 rounded text-[11px] font-semibold border border-white/15 bg-white/5 hover:bg-accent hover:border-accent hover:text-white text-white/80 tabular-nums transition">
                                    K {{ number_format($preset) }}
                                </button>
                            @endforeach
                        </div>
                    </div>

                    <table class="mt-5 w-full text-xs sm:text-[15px] tabular-nums">
                        <thead class="text-white/50 text-[11px] sm:text-xs uppercase tracking-wider">
                            <tr>
                                <th class="pb-2.5 pr-2 font-semibold text-left">Band</th>
                                <th class="pb-2.5 px-2 font-semibold text-center">Rate</th>
                                <th class="pb-2.5 pl-2 font-semibold text-right">Tax</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-white/10">
                            <tr data-band-row="0" class="transition-opacity"><td class="py-2.5 pr-2 whitespace-nowrap">K 0 – 5,100</td><td class="px-2 text-center text-white/75">0%</td><td class="pl-2 text-right whitespace-nowrap" data-band-tax="0">K 0.00</td></tr>
                            <tr data-band-row="1" class="transition-opacity"><td class="py-2.5 pr-2 whitespace-nowrap">K 5,100 – 7,100</td><td class="px-2 text-center text-white/75">20%</td><td class="pl-2 text-right whitespace-nowrap" data-band-tax="1">K 400.00</td></tr>
                            <tr data-band-row="2" class="transition-opacity"><td class="py-2.5 pr-2 whitespace-nowrap">K 7,100 – 9,200</td><td class="px-2 text-center text-white/75">30%</td><td class="pl-2 text-right whitespace-nowrap" data-band-tax="2">K 630.00</td></tr>
                            <tr data-band-row="3" class="transition-opacity"><td class="py-2.5 pr-2 whitespace-nowrap">Above K 9,200</td><td class="px-2 text-center text-white/75">37%</td><td class="pl-2 text-right whitespace-nowrap" data-band-tax="3">K 2,146.00</td></tr>
                        </tbody>
                    </table>

                    <div class="mt-4 flex justify-between items-baseline gap-4 border-t-2 border-accent pt-4">
                        <div>
                            <span class="font-semibold text-accent-light uppercase tracking-wider text-xs sm:text-sm whitespace-nowrap block">Total PAYE</span>
                            <span class="text-[11px] text-white/60 tabular-nums" id="paye-effective-rate">Effective rate: 21.2%</span>
                        </div>
                        <span class="text-2xl sm:text-3xl font-bold tabular-nums whitespace-nowrap" id="paye-total">K 3,176.00</span>
                    </div>

                    {{-- Live Statutory & Net Pay Table --}}
                    <table class="mt-4 w-full text-xs sm:text-sm tabular-nums border-t border-white/10">
                        <tbody class="divide-y divide-white/10">
                            <tr>
                                <td class="py-2 pr-2 text-white/70">NAPSA (Employee 5%, capped)</td>
                                <td class="py-2 pl-2 text-right font-semibold text-white whitespace-nowrap" id="paye-napsa">K 750.00</td>
                            </tr>
                            <tr>
                                <td class="py-2 pr-2 text-white/70">NHIMA (Employee 1%)</td>
                                <td class="py-2 pl-2 text-right font-semibold text-white whitespace-nowrap" id="paye-nhima">K 150.00</td>
                            </tr>
                            <tr class="bg-accent/15">
                                <td class="py-2.5 px-2.5 font-semibold uppercase tracking-wider text-xs text-accent-light">Estimated Net Pay</td>
                                <td class="py-2.5 px-2.5 text-right text-base sm:text-lg font-bold text-white whitespace-nowrap" id="paye-net">K 10,924.00</td>
                            </tr>
                        </tbody>
                    </table>

                    <p class="mt-4 text-xs text-white/50">Uses default 2025/2026 Zambia statutory rules (NAPSA capped at K 1,861.80). <a href="{{ route('compliance') }}" class="underline hover:text-accent">See current rates</a>.</p>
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

    {{-- 2b. Attendance & Shifts --}}
    <section id="attendance" class="scroll-mt-16 bg-white border-b border-slate-200">
        <div class="max-w-7xl mx-auto px-6 lg:px-12 py-24">
            <div class="max-w-3xl">
                <p class="flex items-center gap-3 text-sm font-semibold uppercase tracking-widest text-accent"><span class="h-3 w-3 bg-accent"></span> Attendance &amp; Shifts</p>
                <h2 class="mt-4 text-4xl font-bold tracking-tight text-navy-900">Smart clock-in, <span class="font-light text-accent">built around your shifts.</span></h2>
                <p class="mt-4 text-lg text-slate-600 leading-relaxed">An optional attendance module tailored to Zambian offices, branches, and 24-hour sites — running in Africa/Lusaka time with direct payroll integration.</p>
            </div>
            <div class="mt-12 grid sm:grid-cols-2 lg:grid-cols-3 gap-px bg-sky-200 border border-sky-200">
                @foreach([
                    ['Schedules', 'Weekly & rotating rosters', 'Set Mon–Fri, Mon–Sat half-day, or rotating multi-shift cycles (Morning, Afternoon, Night) with shift swaps.'],
                    ['Geofence', 'Location-verified clock-in', 'Clock-in requires the employee to be inside the work site radius, with configurable GPS accuracy limits.'],
                    ['Smart COB', '20-min away auto clock-out', 'Prompts clock-out at end of shift. Keeps counting if staff stay late; auto-closes if away 20 min past COB (capped at shift end).'],
                    ['Lunch', 'Automatic break deductions', 'Deducts lunch using a fixed lunch window (e.g. 13:00–14:00) or minimum shift hours, with paid/unpaid break options.'],
                    ['Apologies', 'Excuses & remote bypass', 'Staff send late, sick, absent, or offsite/remote apologies. Approved remote requests bypass the geofence for that day.'],
                    ['Push', 'Shift alerts & payroll pull', 'Web Push alerts on arrival and COB (skipping holidays and leave). Pull overtime, missed shifts, and night allowances straight into payroll.'],
                ] as [$tag, $t, $b])
                    <div class="group bg-sky-50 p-6 hover:bg-navy-900 transition-colors duration-300">
                        <span class="inline-block bg-accent text-white text-[11px] font-bold uppercase tracking-wider px-2.5 py-0.5">{{ $tag }}</span>
                        <h3 class="mt-3 text-lg font-semibold text-navy-900 group-hover:text-white transition">{{ $t }}</h3>
                        <p class="mt-1.5 text-sm text-slate-600 leading-relaxed group-hover:text-white/75 transition">{{ $b }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- 2c. Loans, Contractors & Enterprise Controls --}}
    <section id="controls" class="scroll-mt-16 bg-slate-50 border-b border-slate-200">
        <div class="max-w-7xl mx-auto px-6 lg:px-12 py-24">
            <div class="max-w-3xl">
                <p class="flex items-center gap-3 text-sm font-semibold uppercase tracking-widest text-accent"><span class="h-3 w-3 bg-accent"></span> Beyond basic payroll</p>
                <h2 class="mt-4 text-4xl font-bold tracking-tight text-navy-900">Loans, contractors &amp; <span class="font-light text-accent">stronger controls.</span></h2>
                <p class="mt-4 text-lg text-slate-600 leading-relaxed">Built for real finance teams running multiple approvals, currencies, and companies.</p>
            </div>
            <div class="mt-12 grid sm:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach([
                    ['Loans & salary advances', 'Issue staff loans or advances and deduct scheduled repayments automatically in each payroll run with full payoff tracking.'],
                    ['Contractors & WHT', 'Pay independent consultants, calculate 15%/20% withholding tax (WHT), flag misclassification risk, and send downloadable WHT Certificate PDFs via WhatsApp.'],
                    ['Interns & piece workers', 'Capture Academic Attachments (letter-enforced exemptions) and Piece Workers with unit logs, bulk CSV upload, and automatic payroll rollup.'],
                    ['Accounting journals & COA', 'Export strictly balanced double-entry Payroll and Bank Payment journals with editable Chart of Accounts mapping for Sage Pastel, Palladium, QuickBooks & Xero.'],
                    ['Liability schedules & packs', 'Generate month-end Gratuity & Leave Liability Schedules (days & ZMW), printable Approval Pack PDFs, Remittance CSVs, and All-Payslips ZIP downloads.'],
                    ['Custom reports & cost pivots', 'Build custom CSV exports with dynamic period headers, save reusable layouts under My Reports, and analyse costs by Department, Branch, Cost Centre, or Project.'],
                    ['USD contracts paid in ZMW', 'Support optional USD-denominated contracts converted automatically into kwacha at each payroll run\'s exchange rate.'],
                    ['Off-cycle, reopen & reversal', 'Run bonus/off-cycle payrolls, safely reopen approved runs with full revision history, formally reverse finalized runs, and issue retroactive back pay.'],
                    ['Bulk Excel/CSV imports & roles', 'Import employees and monthly variable inputs with batch audit history, maker-checker dual approval, auto-probation tracking, and Ctrl+K search.'],
                ] as [$t, $b])
                    <div class="border-l-4 border-accent bg-white p-6 shadow-sm">
                        <h3 class="text-lg font-semibold text-navy-900">{{ $t }}</h3>
                        <p class="mt-2 text-sm text-slate-600 leading-relaxed">{{ $b }}</p>
                    </div>
                @endforeach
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
                        ['Bulk Email, WhatsApp or Both', 'Send every payslip in one click via Email, direct WhatsApp PDF attachment, or both — with live delivery tracking.'],
                        ['Direct WhatsApp PDF & OTP', 'Deliver payslip PDFs straight to staff on WhatsApp, send approval & decision alerts, and verify bank changes with 6-digit OTPs.'],
                        ['Employee PDF unlock code', 'Staff set their own password/PIN to natively encrypt every payslip, P9 tax certificate, and employment letter PDF.'],
                        ['QR & code verification', 'Every approved payslip includes a unique verification code and QR code anyone can verify at /verify.'],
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

    {{-- 4b. Smart Automation & Tools --}}
    <section id="automation" class="scroll-mt-16 bg-white border-t border-slate-200">
        <div class="max-w-7xl mx-auto px-6 lg:px-12 py-20">
            <p class="flex items-center gap-3 text-sm font-semibold uppercase tracking-widest text-accent"><span class="h-3 w-3 bg-accent"></span> Smart Automation</p>
            <h2 class="mt-4 text-4xl font-bold tracking-tight text-navy-900">Built to feel <span class="font-light text-accent">effortless.</span></h2>
            <p class="mt-4 text-lg text-slate-600 max-w-2xl leading-relaxed">Everything modern Zambian HR &amp; finance teams need — built right in, zero extra add-ons required.</p>
            <div class="mt-10 grid sm:grid-cols-2 lg:grid-cols-4 gap-6">
                @foreach([
                    ['Ask ZamSmart & Health Score', 'Instant answers from live payroll data plus a 0–100 pre-flight readiness score flagging missing IDs, contracts, and alerts.'],
                    ['Exit & Gratuity Calculator', 'Compute pro-rata pay, leave encashment, notice, fixed-term gratuity, redundancy severance, and loan deductions with Certificate of Service PDF.'],
                    ['Gross-Up (Net → Gross)', 'Enter any target take-home pay and instantly solve the exact basic salary, PAYE, NAPSA, NHIMA, and employer cost.'],
                    ['Self-Onboarding Links', 'Send a private link on WhatsApp so new hires submit NRC, TPIN, SSN, and bank/MoMo details straight from their phone.'],
                    ['Official Letters on Demand', 'Employees download branded Employment Verification Letters (for bank loans, landlords & visas) and P9 PDFs in one click.'],
                    ['BOZ 17-Bank Auto-Fill', 'Pick any Zambian bank & branch to auto-populate Bank Code, SWIFT/BIC & Sort Code, plus instant 055/056/057 MoMo detection.'],
                    ['Per-Org Departments & Leave Rates', 'Set standard/custom departments, monthly leave accrual (≥2.0 days/mo), and daily payout divisors with optional per-contract overrides.'],
                    ['Dark Mode & View Size', 'Every user chooses Light or Dark mode and Small, Medium, or Large view size across desktop and mobile.'],
                ] as [$t, $b])
                    <div class="border-t-2 border-accent pt-4">
                        <p class="font-semibold text-navy-900">{{ $t }}</p>
                        <p class="mt-1 text-sm text-slate-600 leading-relaxed">{{ $b }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- 5. Self-service --}}
    <section id="self-service" class="scroll-mt-16 bg-slate-50 border-y border-slate-200">
        <div class="max-w-7xl mx-auto px-6 lg:px-12 py-24">
            <div class="max-w-3xl">
                <p class="flex items-center gap-3 text-sm font-semibold uppercase tracking-widest text-accent"><span class="h-3 w-3 bg-accent"></span> Employee self-service</p>
                <h2 class="mt-4 text-4xl font-bold tracking-tight text-navy-900">Fewer questions for HR. <span class="font-light text-accent">More answers for staff.</span></h2>
                <p class="mt-4 text-lg text-slate-600 leading-relaxed">An installable, offline-ready web app (PWA) with dedicated tabs — <strong>Home</strong>, <strong>Payslips</strong>, <strong>Leave</strong>, <strong>Docs</strong>, and <strong>Requests</strong> — so staff handle everyday tasks from their phone.</p>
            </div>
            <div class="mt-12 grid sm:grid-cols-2 lg:grid-cols-4 gap-6">
                @foreach([
                    ['Payslips & P9 forms', 'View, download, and cache recent payslips offline, plus download annual P9 summaries for any tax year.', 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z'],
                    ['Leave & balances', 'Apply for leave using working-day counting from your schedule and inspect the full leave ledger.', 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z'],
                    ['Docs & e-signing', 'Upload requested documents and review/accept written employment contracts electronically (ECA 2019).', 'M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12'],
                    ['Requests & attendance', 'Submit salary advance or bank-detail change requests, swap shifts, send apologies, and clock in with GPS.', 'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z'],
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
                <ol class="mt-8 space-y-3.5">
                    @foreach([
                        ['Request', 'Ask one employee or many at once. They receive an email and see the request in their portal.'],
                        ['Upload', 'Employees upload from the portal, or HR uploads on their behalf.'],
                        ['Review', 'Approve or reject each document, with a note explaining what needs to change.'],
                        ['Track expiry', 'Documents such as work permits are flagged 30 days before they expire.'],
                    ] as $i => [$t, $b])
                        <li class="keep-left flex items-start gap-4 rounded-xl border border-slate-200/80 bg-slate-50/70 hover:bg-white p-4 shadow-sm transition">
                            <span class="text-2xl font-light text-accent tabular-nums leading-none shrink-0">0{{ $i + 1 }}</span>
                            <div class="flex-1"><p class="font-bold text-navy-900">{{ $t }}</p><p class="mt-0.5 text-sm text-slate-600 leading-relaxed">{{ $b }}</p></div>
                        </li>
                    @endforeach
                </ol>
            </div>
            <div class="keep-left bg-slate-50 border border-slate-200 p-6 sm:p-8">
                <h3 class="text-lg font-semibold text-navy-900">Default document checklist</h3>
                <ul class="mt-6 divide-y divide-slate-200">
                    @foreach($documents as $i => $doc)
                        <li class="flex items-center justify-between gap-4 py-3">
                            <span class="text-slate-700 text-left">{{ $doc }}</span>
                            <span class="text-xs font-semibold uppercase tracking-wider shrink-0 {{ $i < 6 ? 'text-accent' : 'text-slate-400' }}">{{ $i < 6 ? 'Required' : 'Optional' }}</span>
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

@push('scripts')
<script>
(function () {
    const input = document.getElementById('paye-taxable-input');
    const range = document.getElementById('paye-taxable-range');
    if (!input || !range) return;

    const bands = [
        { min: 0, max: 5100, rate: 0.00 },
        { min: 5100, max: 7100, rate: 0.20 },
        { min: 7100, max: 9200, rate: 0.30 },
        { min: 9200, max: null, rate: 0.37 },
    ];
    const NAPSA_RATE = 0.05;
    const NAPSA_MAX = 1861.80;
    const NHIMA_RATE = 0.01;

    const fmt = (n) => 'K ' + Number(n || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

    function update(val) {
        const taxable = Math.max(0, Number(val) || 0);
        let totalPaye = 0;

        bands.forEach((b, idx) => {
            const upper = b.max === null ? taxable : Math.min(taxable, b.max);
            const inBand = Math.max(0, upper - b.min);
            const tax = Math.round(inBand * b.rate * 100) / 100;
            totalPaye += tax;

            const cell = document.querySelector(`[data-band-tax="${idx}"]`);
            const row = document.querySelector(`[data-band-row="${idx}"]`);
            if (cell) cell.textContent = fmt(tax);
            if (row) row.style.opacity = taxable > b.min ? '1' : '0.4';
        });

        totalPaye = Math.round(totalPaye * 100) / 100;
        const napsa = Math.round(Math.min(taxable * NAPSA_RATE, NAPSA_MAX) * 100) / 100;
        const nhima = Math.round(taxable * NHIMA_RATE * 100) / 100;
        const net = Math.max(0, Math.round((taxable - totalPaye - napsa - nhima) * 100) / 100);
        const effRate = taxable > 0 ? ((totalPaye / taxable) * 100).toFixed(1) : '0.0';

        document.getElementById('paye-total').textContent = fmt(totalPaye);
        document.getElementById('paye-effective-rate').textContent = `Effective rate: ${effRate}%`;
        document.getElementById('paye-napsa').textContent = fmt(napsa);
        document.getElementById('paye-nhima').textContent = fmt(nhima);
        document.getElementById('paye-net').textContent = fmt(net);

        document.querySelectorAll('[data-paye-preset]').forEach((btn) => {
            const isMatch = Number(btn.getAttribute('data-paye-preset')) === taxable;
            btn.classList.toggle('bg-accent', isMatch);
            btn.classList.toggle('border-accent', isMatch);
            btn.classList.toggle('text-white', isMatch);
            btn.classList.toggle('bg-white/5', !isMatch);
            btn.classList.toggle('border-white/15', !isMatch);
        });
    }

    input.addEventListener('input', () => {
        range.value = Math.min(Number(range.max), Math.max(0, Number(input.value) || 0));
        update(input.value);
    });

    range.addEventListener('input', () => {
        input.value = range.value;
        update(range.value);
    });

    document.querySelectorAll('[data-paye-preset]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const v = btn.getAttribute('data-paye-preset');
            input.value = v;
            range.value = v;
            update(v);
        });
    });

    update(input.value);
})();
</script>
@endpush
