@extends('layouts.marketing')

@section('title', cms('compliance.meta_title'))
@section('description', cms('compliance.meta_description'))

@php
    $money = fn ($v) => 'K '.number_format((float) $v, 2);
    $pct = fn ($v) => rtrim(rtrim(number_format((float) $v * 100, 2), '0'), '.').'%';

    $eca = [
        ['Written consent for deductions', 'Section 68 requires an employee\'s written consent for deductions beyond those required by law. ZamSmart tracks consent for each voluntary deduction and warns when it is missing.'],
        ['Minimum wages', 'Basic pay is checked against the minimum wage floor for each employee\'s sector and grade (or their registered CBA scale). A shortfall blocks the payroll run until it is fixed.'],
        ['Overtime', 'Normal and public-holiday overtime are paid at separate multipliers of the hourly rate, derived from standard monthly hours.'],
        ['Annual leave & org rates', 'Leave accrues monthly at your organisation\'s configured rate (enforced ≥ 2.0 days/month statutory minimum) with optional per-contract overrides and customizable daily payout divisors.'],
        ['Sick, maternity & Mother\'s Day', 'Built-in ECA s.38 sick-leave pay tiers (full/half/unpaid over rolling 12 months), s.41–45 maternity eligibility tests, and s.47 Mother\'s Day (1 paid day/month).'],
        ['Interns, piece work & consultants', 'Letter-enforced exemptions for academic attachments, output-based piece-work logs checked against hourly minimum wage, and WHT Certificate PDFs for independent consultants.'],
        ['Fixed-term contracts & exit gratuity', 'Gratuity accrues on fixed-term contracts with 90-day expiry alerts, month-end liability schedules, Exit & Gratuity Calculator, and Certificate of Service PDF.'],
        ['Written contracts & e-signing', 'Generate ECA 2019 written contracts, send them to the employee portal, and record electronic acceptance or decline with timestamps.'],
        ['WhatsApp OTP & encrypted PDFs', 'Employee bank/mobile-money changes are gated by a 6-digit WhatsApp OTP and admin approval. Every employee can lock their PDF payslips, P9s, and letters with a personal password.'],
        ['Automated filing & probation alerts', 'Automatic Email and WhatsApp statutory reminders before due dates, plus automated daily probation completion checks recorded in the audit trail.'],
        ['Payslip records & formal reversal', 'Approved runs are locked with frozen snapshots. Reopening keeps full revision history, and finalized runs can be formally reversed with an audit reason.'],
    ];
@endphp

@section('content')
    @include('partials.marketing.page-hero', [
        'eyebrow' => 'Compliance',
        'title' => cms('compliance.hero_title'),
        'subtitle' => cms('compliance.hero_subtitle'),
        'intro' => cms('compliance.hero_intro'),
    ])

    {{-- Bodies --}}
    <section class="bg-white border-b border-slate-200">
        <div class="max-w-7xl mx-auto px-6 lg:px-12 py-16 grid grid-cols-2 lg:grid-cols-4 gap-6">
            @foreach([
                ['ZRA', 'Zambia Revenue Authority', 'PAYE on taxable emoluments'],
                ['NAPSA', 'National Pension Scheme Authority', 'Pension contributions'],
                ['NHIMA', 'National Health Insurance Management Authority', 'Health insurance contributions'],
                ['ECA 2019', 'Employment Code Act No. 3 of 2019', 'Employment conditions'],
            ] as [$short, $long, $what])
                <div class="border-l-4 border-accent bg-slate-50 px-6 py-6">
                    <p class="text-2xl font-bold text-navy-900">{{ $short }}</p>
                    <p class="mt-1 text-sm font-semibold text-slate-600">{{ $long }}</p>
                    <p class="mt-1 text-sm text-slate-500">{{ $what }}</p>
                </div>
            @endforeach
        </div>
    </section>

    {{-- Current rates --}}
    <section id="rates" class="bg-slate-50 border-b border-slate-200">
        <div class="max-w-7xl mx-auto px-6 lg:px-12 py-24">
            <div class="flex flex-col lg:flex-row lg:items-end lg:justify-between gap-6">
                <div class="max-w-2xl">
                    <p class="flex items-center gap-3 text-sm font-semibold uppercase tracking-widest text-accent"><span class="h-3 w-3 bg-accent"></span> Current rates</p>
                    <h2 class="mt-4 text-4xl font-bold tracking-tight text-navy-900">The rules payroll <span class="font-light text-accent">runs on today.</span></h2>
                    <p class="mt-4 text-lg text-slate-600">These figures come straight from the active statutory rule set in the system, so this page always matches what is calculated.</p>
                </div>
                @if($rules)
                    <div class="bg-navy-900 text-white px-6 py-4">
                        <p class="text-xs uppercase tracking-widest text-accent-light">Active rule set</p>
                        <p class="font-semibold">{{ $rules->name }}</p>
                        <p class="text-sm text-white/60">Effective from {{ $rules->effective_from?->format('j M Y') }}</p>
                    </div>
                @endif
            </div>

            @if($rules)
                <div class="mt-12 grid lg:grid-cols-2 gap-8">
                    {{-- PAYE --}}
                    <div class="bg-white border border-slate-200 p-8">
                        <h3 class="text-xl font-semibold text-navy-900">ZRA PAYE bands <span class="text-sm font-normal text-slate-500">(monthly)</span></h3>
                        <table class="mt-6 w-full text-[15px] tabular-nums">
                            <thead class="text-left text-xs uppercase tracking-wider text-slate-400">
                                <tr><th class="pb-3 font-semibold">Monthly taxable income</th><th class="pb-3 font-semibold text-right">Rate</th></tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach($rules->paye_bands ?? [] as $band)
                                    <tr>
                                        <td class="py-3 text-slate-700">
                                            @if($band['max'] === null)
                                                Above {{ $money($band['min']) }}
                                            @else
                                                {{ $money($band['min']) }} – {{ $money($band['max']) }}
                                            @endif
                                        </td>
                                        <td class="py-3 text-right font-semibold text-navy-900">{{ $pct($band['rate']) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    {{-- Contributions --}}
                    <div class="bg-white border border-slate-200 p-8">
                        <h3 class="text-xl font-semibold text-navy-900">Social security &amp; health</h3>
                        <div class="mt-6 grid sm:grid-cols-2 gap-6">
                            <div class="border-t-2 border-accent pt-4">
                                <p class="text-sm font-semibold uppercase tracking-wider text-slate-400">NAPSA</p>
                                <p class="mt-2 text-3xl font-bold text-navy-900 tabular-nums">{{ $pct($rules->napsa_employee_rate) }} + {{ $pct($rules->napsa_employer_rate) }}</p>
                                <p class="text-sm text-slate-500">Employee + employer, on {{ $rules->napsa_base === 'basic' ? 'basic pay' : 'gross pay' }}</p>
                                <dl class="mt-4 space-y-1 text-sm tabular-nums">
                                    <div class="flex justify-between"><dt class="text-slate-500">Insurable ceiling</dt><dd class="font-semibold">{{ $money($rules->napsa_insurable_ceiling) }}</dd></div>
                                    <div class="flex justify-between"><dt class="text-slate-500">Max employee share</dt><dd class="font-semibold">{{ $money($rules->napsa_max_employee_contribution) }}</dd></div>
                                </dl>
                            </div>
                            <div class="border-t-2 border-accent pt-4">
                                <p class="text-sm font-semibold uppercase tracking-wider text-slate-400">NHIMA</p>
                                <p class="mt-2 text-3xl font-bold text-navy-900 tabular-nums">{{ $pct($rules->nhima_employee_rate) }} + {{ $pct($rules->nhima_employer_rate) }}</p>
                                <p class="text-sm text-slate-500">Employee + employer, on {{ ($rules->nhima_base ?? 'basic') === 'gross' ? 'gross pay' : 'basic pay' }}</p>
                                <dl class="mt-4 space-y-1 text-sm">
                                    <div class="flex justify-between"><dt class="text-slate-500">Ceiling</dt><dd class="font-semibold">None</dd></div>
                                </dl>
                            </div>
                        </div>
                    </div>

                    {{-- Minimum wages --}}
                    <div class="bg-white border border-slate-200 p-8">
                        @php
                            $floors = collect(! empty($rules->minimum_wage_schedules) ? $rules->minimum_wage_schedules : \App\Support\StatutoryWageSchedule::defaults())
                                ->map(fn ($grades) => collect($grades)->pluck('monthly')->filter(fn ($m) => $m !== null && (float) $m > 0)->min())
                                ->filter();
                        @endphp
                        <h3 class="text-xl font-semibold text-navy-900">Minimum wage floors <span class="text-sm font-normal text-slate-500">(monthly basic, lowest grade)</span></h3>
                        <table class="mt-6 w-full text-[15px] tabular-nums">
                            <tbody class="divide-y divide-slate-100">
                                @foreach($floors as $sector => $amount)
                                    <tr>
                                        <td class="py-3 text-slate-700">{{ \App\Support\StatutoryWageSchedule::SECTORS[$sector] ?? ucfirst($sector) }}</td>
                                        <td class="py-3 text-right font-semibold text-navy-900">from {{ $money($amount) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    {{-- Working time & leave --}}
                    <div class="bg-white border border-slate-200 p-8">
                        <h3 class="text-xl font-semibold text-navy-900">Working time &amp; leave</h3>
                        <dl class="mt-6 divide-y divide-slate-100 text-[15px] tabular-nums">
                            <div class="flex justify-between py-3"><dt class="text-slate-700">Standard monthly hours</dt><dd class="font-semibold text-navy-900">{{ rtrim(rtrim(number_format($rules->standard_monthly_hours, 2), '0'), '.') }}</dd></div>
                            <div class="flex justify-between py-3"><dt class="text-slate-700">Normal overtime</dt><dd class="font-semibold text-navy-900">{{ rtrim(rtrim(number_format($rules->overtime_normal_multiplier, 2), '0'), '.') }}× hourly rate</dd></div>
                            <div class="flex justify-between py-3"><dt class="text-slate-700">Public-holiday overtime</dt><dd class="font-semibold text-navy-900">{{ rtrim(rtrim(number_format($rules->overtime_holiday_multiplier, 2), '0'), '.') }}× hourly rate</dd></div>
                            <div class="flex justify-between py-3"><dt class="text-slate-700">Annual leave accrual</dt><dd class="font-semibold text-navy-900">{{ rtrim(rtrim(number_format($rules->annual_leave_days_per_month, 2), '0'), '.') }} days / month</dd></div>
                        </dl>
                    </div>
                </div>
            @else
                <div class="mt-12 border border-slate-200 bg-white p-8 text-slate-600">
                    No statutory rule set is configured yet. Once an administrator sets one up under <span class="font-semibold text-navy-900">Statutory &amp; Settings</span>, the current rates will appear here.
                </div>
            @endif

            <p class="mt-8 text-sm text-slate-500">Rates are maintained by your administrator. Always confirm current figures with ZRA, NAPSA and NHIMA guidance before filing returns.</p>
        </div>
    </section>

    {{-- Versioning --}}
    <section class="relative overflow-hidden bg-gradient-to-br from-navy-900 via-navy-800 to-navy-950 text-white">
        <div class="pointer-events-none absolute right-[10%] top-0 h-full w-64 bg-gradient-to-b from-accent/20 to-transparent clip-shard-b"></div>
        <div class="relative max-w-7xl mx-auto px-6 lg:px-12 py-24 grid lg:grid-cols-2 gap-16 items-center">
            <div>
                <p class="flex items-center gap-3 text-sm font-semibold uppercase tracking-widest text-accent"><span class="h-3 w-3 bg-accent"></span> Versioned rules</p>
                <h2 class="mt-4 text-4xl font-bold tracking-tight">When the law changes, <span class="font-light text-accent">history doesn't.</span></h2>
                <p class="mt-4 text-lg text-white/75 leading-relaxed">Each set of statutory rates has an effective date. When a budget announcement changes a band or a ceiling, add a new version. New runs pick it up from their pay date, while past runs keep the rates they were calculated with.</p>
            </div>
            <div class="space-y-4">
                @foreach([
                    ['Previous rule set', 'Used by older runs', 'border-white/15 bg-white/5 text-white/60'],
                    ['Current rule set', 'Applied to new runs from its effective date', 'border-accent bg-accent/10 text-white'],
                    ['Future rule set', 'Added ahead of time, applied automatically when it takes effect', 'border-white/15 border-dashed text-white/60'],
                ] as [$t, $b, $style])
                    <div class="border-2 {{ $style }} px-6 py-5">
                        <p class="text-lg font-semibold">{{ $t }}</p>
                        <p class="text-sm">{{ $b }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Employment Code Act --}}
    <section class="bg-white">
        <div class="max-w-7xl mx-auto px-6 lg:px-12 py-24">
            <div class="max-w-3xl">
                <p class="flex items-center gap-3 text-sm font-semibold uppercase tracking-widest text-accent"><span class="h-3 w-3 bg-accent"></span> Employment Code Act</p>
                <h2 class="mt-4 text-4xl font-bold tracking-tight text-navy-900">Employment Code Act, <span class="font-light text-accent">built into the workflow.</span></h2>
                <p class="mt-4 text-lg text-slate-600 leading-relaxed">Key requirements of the Employment Code Act No. 3 of 2019 are checked as part of each run, not left to memory.</p>
            </div>
            <div class="mt-12 grid sm:grid-cols-2 lg:grid-cols-3 gap-px bg-slate-200 border border-slate-200">
                @foreach($eca as [$t, $b])
                    <div class="bg-white p-8">
                        <span class="h-3 w-3 block bg-accent"></span>
                        <h3 class="mt-5 text-lg font-semibold text-navy-900">{{ $t }}</h3>
                        <p class="mt-2 text-slate-600 leading-relaxed">{{ $b }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Returns & records --}}
    <section class="bg-slate-50 border-t border-slate-200">
        <div class="max-w-7xl mx-auto px-6 lg:px-12 py-24 grid lg:grid-cols-2 gap-16">
            <div>
                <p class="flex items-center gap-3 text-sm font-semibold uppercase tracking-widest text-accent"><span class="h-3 w-3 bg-accent"></span> Returns</p>
                <h2 class="mt-4 text-3xl font-bold tracking-tight text-navy-900">Compliance Centre &amp; return files</h2>
                <p class="mt-4 text-slate-600 leading-relaxed">Track due and filed returns in the Compliance Centre with automatic email reminders 7 days before due dates and when overdue. Export ready files for every run, including employee TPIN, NAPSA SSN, and NHIMA numbers.</p>
                <ul class="mt-6 space-y-3">
                    @foreach(['Portal-exact ZRA PAYE, NAPSA & NHIMA CSVs (heading toggle)', 'Contractor WHT schedules & downloadable WHT Certificate PDFs', 'Balanced Payroll & Bank Payment Journals (COA mapped)', 'Missing Employee Details pre-return compliance report'] as $f)
                        <li class="flex items-center gap-3 text-slate-700"><span class="h-2.5 w-2.5 bg-accent"></span>{{ $f }}</li>
                    @endforeach
                </ul>
            </div>
            <div>
                <p class="flex items-center gap-3 text-sm font-semibold uppercase tracking-widest text-accent"><span class="h-3 w-3 bg-accent"></span> Records</p>
                <h2 class="mt-4 text-3xl font-bold tracking-tight text-navy-900">Employee compliance files</h2>
                <p class="mt-4 text-slate-600 leading-relaxed">Missing statutory IDs are flagged on every run, and the document checklist keeps NRC, TPIN, NAPSA and NHIMA evidence on file for each employee.</p>
                <ul class="mt-6 space-y-3">
                    @foreach(['Annual P9 tax summaries for employees', 'Audit trail of resolved anomaly alerts', 'Record of who approved each run, and when', 'Expiry tracking for permits and licences'] as $f)
                        <li class="flex items-center gap-3 text-slate-700"><span class="h-2.5 w-2.5 bg-accent"></span>{{ $f }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    </section>

    @include('partials.marketing.cta', ['ctaTitle' => 'Stay compliant', 'ctaSubtitle' => 'every pay day.'])
@endsection
