@extends('layouts.marketing')

@section('title', 'How it Works — ZamSmart Payroll')
@section('description', 'Set up once, then run payroll in three steps: create a draft, review and approve, pay and distribute payslips.')

@php
    $setup = [
        ['Company profile', 'Add your company details, TPIN and bank information. They appear on every payslip and export.'],
        ['Statutory rules', 'Confirm the PAYE bands, NAPSA, NHIMA, overtime and minimum wage settings, or add a new rule version when rates change.'],
        ['Pay components', 'Switch on the allowances and deductions you use from the built-in catalogue, and add your own.'],
        ['Employees & contracts', 'Add each employee with their statutory IDs, bank or mobile-money details, and an active contract with basic pay and recurring components.'],
        ['Documents', 'Choose the documents every employee must provide and send requests in bulk.'],
    ];

    $steps = [
        [
            'title' => 'Create a draft run',
            'lead' => 'Pick the pay period and pay date. That\'s it.',
            'points' => [
                'Payroll is calculated for every active employee from their current contract.',
                'The statutory rule version in force on the pay date is applied and stored with the run.',
                'Each employee is compared with their last approved run to spot unusual changes.',
            ],
            'visual' => 'draft',
        ],
        [
            'title' => 'Review & adjust',
            'lead' => 'Go through the run employee by employee, with live recalculation as you edit.',
            'points' => [
                'Add overtime hours, one-off bonuses, field days or other variable pay for the month.',
                'Set a pro-rata factor for anyone who joined or left part-way through the period.',
                'See the effect on PAYE, NAPSA, NHIMA and net pay before you save.',
                'Resolve each anomaly flag with a note, so there is a record of why it was accepted.',
            ],
            'visual' => 'review',
        ],
        [
            'title' => 'Approve & lock',
            'lead' => 'Approve once every blocker is cleared. The run is then locked for good.',
            'points' => [
                'Runs with unresolved blocker alerts cannot be approved.',
                'Approval records who approved the run and when.',
                'A snapshot of each payslip is frozen and PDF payslips are generated.',
                'Annual leave balances accrue for every employee in the run.',
            ],
            'visual' => 'approve',
        ],
        [
            'title' => 'Pay & distribute',
            'lead' => 'Pay your people, file your returns and send payslips.',
            'points' => [
                'Download the bank payment batch and the ZRA PAYE, NAPSA and NHIMA return files.',
                'Mark the run as paid once salaries have gone out.',
                'Email every payslip in one go, or share secure WhatsApp links.',
                'Employees can also download payslips from their portal at any time.',
            ],
            'visual' => 'pay',
        ],
    ];

    $faqs = [
        ['Can I change a payroll run after it\'s approved?', 'No. Approval locks the run and freezes each payslip, so what employees received always matches your records. Make corrections in the next run, for example with an arrears or back pay component.'],
        ['What happens when tax rates change?', 'Add a new statutory rule version with its effective date. New runs use the version in force on their pay date, and older runs keep the rates they were calculated with.'],
        ['What counts as a blocker?', 'Zero or negative net pay, basic pay below the minimum wage for the employee\'s category, and two employees sharing a bank or mobile-money account. These must be resolved before approval.'],
        ['Do employees need an account to get their payslip?', 'No. WhatsApp links work without logging in and expire after 14 days. Employees with a portal account can also download all their payslips and P9 forms.'],
        ['Who can see what?', 'HR / Admin users manage employees, payroll, leave and settings. Employees only see their own payslips, leave and documents in the self-service portal.'],
    ];
@endphp

@section('content')
    @include('partials.marketing.page-hero', [
        'eyebrow' => 'How it Works',
        'title' => 'From Draft to Paid',
        'subtitle' => 'In Four Clear Steps',
        'intro' => 'Set up your company once. After that, every month follows the same simple workflow, with checks built in at each step so nothing slips through.',
    ])

    {{-- Status pipeline --}}
    <section class="bg-white border-b border-slate-200">
        <div class="max-w-7xl mx-auto px-6 lg:px-12 py-12">
            <div class="grid grid-cols-3 text-center">
                @foreach([['Draft', 'Calculate, edit and review'], ['Approved', 'Locked, payslips generated'], ['Paid', 'Salaries disbursed']] as $i => [$status, $desc])
                    <div class="relative">
                        @if($i > 0)<div class="absolute top-5 right-1/2 w-full h-0.5 bg-accent/40"></div>@endif
                        <span class="relative mx-auto flex h-10 w-10 items-center justify-center bg-accent text-white font-bold">{{ $i + 1 }}</span>
                        <p class="mt-3 text-lg font-semibold text-navy-900">{{ $status }}</p>
                        <p class="text-sm text-slate-500">{{ $desc }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- One-time setup --}}
    <section class="bg-slate-50 border-b border-slate-200">
        <div class="max-w-7xl mx-auto px-6 lg:px-12 py-24 grid lg:grid-cols-3 gap-12">
            <div>
                <p class="flex items-center gap-3 text-sm font-semibold uppercase tracking-widest text-accent"><span class="h-3 w-3 bg-accent"></span> Before you start</p>
                <h2 class="mt-4 text-4xl font-bold tracking-tight text-navy-900">One-time <span class="font-light text-accent">setup.</span></h2>
                <p class="mt-4 text-lg text-slate-600 leading-relaxed">Sensible Zambian defaults are already in place. Check them, add your team, and you're ready for your first run.</p>
            </div>
            <ol class="lg:col-span-2 grid sm:grid-cols-2 gap-px bg-slate-200 border border-slate-200">
                @foreach($setup as $i => [$t, $b])
                    <li class="bg-white p-6 {{ $loop->last ? 'sm:col-span-2' : '' }}">
                        <span class="text-sm font-semibold text-accent tabular-nums">Setup {{ $i + 1 }}</span>
                        <h3 class="mt-2 text-lg font-semibold text-navy-900">{{ $t }}</h3>
                        <p class="mt-1 text-slate-600 leading-relaxed">{{ $b }}</p>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    {{-- Monthly steps --}}
    <section class="bg-white">
        <div class="max-w-7xl mx-auto px-6 lg:px-12 pt-24">
            <p class="flex items-center gap-3 text-sm font-semibold uppercase tracking-widest text-accent"><span class="h-3 w-3 bg-accent"></span> Every month</p>
            <h2 class="mt-4 text-4xl font-bold tracking-tight text-navy-900">The payroll <span class="font-light text-accent">workflow.</span></h2>
        </div>

        @foreach($steps as $i => $step)
            <div class="max-w-7xl mx-auto px-6 lg:px-12 py-16 grid lg:grid-cols-2 gap-16 items-center {{ $loop->last ? 'pb-24' : 'border-b border-slate-100' }}">
                <div class="{{ $i % 2 ? 'lg:order-2' : '' }}">
                    <span class="text-6xl font-light text-accent tabular-nums">0{{ $i + 1 }}</span>
                    <div class="mt-4 mx-auto md:mx-0 h-0.5 w-12 bg-accent"></div>
                    <h3 class="mt-6 text-3xl font-bold text-navy-900">{{ $step['title'] }}</h3>
                    <p class="mt-2 text-lg text-slate-600">{{ $step['lead'] }}</p>
                    <ul class="mt-6 space-y-3">
                        @foreach($step['points'] as $point)
                            <li class="flex gap-3 text-slate-700">
                                <svg class="mt-1 h-5 w-5 shrink-0 text-accent" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                <span>{{ $point }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>

                <div class="relative {{ $i % 2 ? 'lg:order-1' : '' }}">
                    <div class="absolute -inset-4 bg-gradient-to-br from-accent/15 to-transparent clip-shard-b"></div>

                    @if($step['visual'] === 'draft')
                        <div class="relative bg-white border border-slate-200 shadow-xl p-8">
                            <p class="text-xs uppercase tracking-widest text-slate-400">New payroll run</p>
                            <div class="mt-6 space-y-4">
                                <div><p class="text-sm font-semibold text-slate-600">Pay period</p><div class="mt-1 border border-slate-300 px-4 py-2.5 text-navy-900">December 2026</div></div>
                                <div><p class="text-sm font-semibold text-slate-600">Pay date</p><div class="mt-1 border border-slate-300 px-4 py-2.5 text-navy-900">28 Dec 2026</div></div>
                                <div class="bg-accent text-white text-center font-semibold py-3">Create draft run</div>
                            </div>
                        </div>
                    @elseif($step['visual'] === 'review')
                        <div class="relative bg-white border border-slate-200 shadow-xl p-8 tabular-nums">
                            <div class="flex items-center justify-between">
                                <p class="font-semibold text-navy-900">Sample Employee</p>
                                <span class="text-xs font-semibold uppercase tracking-wider text-accent">Live preview</span>
                            </div>
                            <div class="mt-6 grid grid-cols-2 gap-4 text-sm">
                                <div class="border border-slate-200 p-3"><p class="text-slate-500">Overtime (normal)</p><p class="text-lg font-semibold text-navy-900">8 hrs</p></div>
                                <div class="border border-slate-200 p-3"><p class="text-slate-500">Pro-rata factor</p><p class="text-lg font-semibold text-navy-900">1.00</p></div>
                            </div>
                            <div class="mt-4 border border-amber-200 bg-amber-50 p-3 text-sm text-amber-800">
                                <span class="font-semibold">Warning:</span> net pay changed by more than 15% since last run.
                            </div>
                            <div class="mt-4 flex justify-between items-baseline bg-navy-900 text-white px-4 py-3">
                                <span class="text-sm uppercase tracking-wider text-accent-light">Net pay</span>
                                <span class="text-xl font-bold">Recalculated</span>
                            </div>
                        </div>
                    @elseif($step['visual'] === 'approve')
                        <div class="relative bg-navy-900 text-white shadow-xl p-8">
                            <p class="text-xs uppercase tracking-widest text-accent-light">Approval checklist</p>
                            <ul class="mt-6 space-y-3">
                                @foreach(['0 unresolved blockers', 'Warnings reviewed', 'Payslip snapshots frozen', 'PDF payslips generated'] as $item)
                                    <li class="flex items-center gap-3">
                                        <span class="flex h-6 w-6 items-center justify-center bg-accent"><svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg></span>
                                        {{ $item }}
                                    </li>
                                @endforeach
                            </ul>
                            <div class="mt-6 flex items-center gap-3 border-t border-white/10 pt-4 text-sm text-white/70">
                                <svg class="h-5 w-5 text-accent" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                                Run locked. No further edits.
                            </div>
                        </div>
                    @else
                        <div class="relative grid grid-cols-2 gap-4">
                            @foreach(['Bank payment batch', 'ZRA PAYE return', 'NAPSA return', 'NHIMA return'] as $file)
                                <div class="bg-white border border-slate-200 shadow-lg p-5">
                                    <span class="text-xs font-semibold uppercase tracking-widest text-slate-400">CSV</span>
                                    <p class="mt-2 font-semibold text-navy-900">{{ $file }}</p>
                                </div>
                            @endforeach
                            <div class="col-span-2 flex items-center justify-between bg-accent text-white px-5 py-4 font-semibold">
                                <span>Email all payslips</span><span aria-hidden="true">→</span>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        @endforeach
    </section>

    {{-- Roles --}}
    <section class="relative overflow-hidden bg-gradient-to-br from-navy-900 via-navy-800 to-navy-950 text-white">
        <div class="pointer-events-none absolute right-[10%] top-0 h-full w-64 bg-gradient-to-b from-accent/20 to-transparent clip-shard-b"></div>
        <div class="relative max-w-7xl mx-auto px-6 lg:px-12 py-24">
            <p class="flex items-center gap-3 text-sm font-semibold uppercase tracking-widest text-accent"><span class="h-3 w-3 bg-accent"></span> Two roles</p>
            <h2 class="mt-4 text-4xl font-bold tracking-tight">Built for HR. <span class="font-light text-accent">Open to everyone.</span></h2>
            <div class="mt-12 grid md:grid-cols-2 gap-8">
                @foreach([
                    ['HR / Admin', ['Manage employees, contracts and documents', 'Create, review, approve and pay payroll runs', 'Approve or reject leave requests', 'Maintain statutory rules and pay components', 'Download statutory and bank exports']],
                    ['Employee', ['View and download their own payslips', 'Download annual P9 tax forms', 'Request leave and check their balance', 'Upload documents HR has requested']],
                ] as [$role, $abilities])
                    <div class="border border-white/15 bg-white/5 p-8">
                        <h3 class="text-2xl font-semibold">{{ $role }}</h3>
                        <ul class="mt-6 space-y-3 text-white/80">
                            @foreach($abilities as $a)
                                <li class="flex gap-3"><span class="mt-2 h-2 w-2 shrink-0 bg-accent"></span>{{ $a }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- FAQ --}}
    <section class="bg-white">
        <div class="max-w-4xl mx-auto px-6 lg:px-12 py-24">
            <p class="flex items-center gap-3 text-sm font-semibold uppercase tracking-widest text-accent"><span class="h-3 w-3 bg-accent"></span> FAQ</p>
            <h2 class="mt-4 text-4xl font-bold tracking-tight text-navy-900">Common <span class="font-light text-accent">questions.</span></h2>
            <div class="keep-left mt-10 divide-y divide-slate-200 border-y border-slate-200">
                @foreach($faqs as [$q, $a])
                    <details class="group py-6">
                        <summary class="flex cursor-pointer items-center justify-between gap-6 text-lg font-semibold text-navy-900 text-left">
                            <span class="text-left">{{ $q }}</span>
                            <span class="faq-icon flex h-8 w-8 shrink-0 items-center justify-center bg-accent/10 text-accent text-xl transition-transform">+</span>
                        </summary>
                        <p class="mt-4 text-slate-600 leading-relaxed text-left">{{ $a }}</p>
                    </details>
                @endforeach
            </div>
        </div>
    </section>

    @include('partials.marketing.cta', ['ctaSecondaryUrl' => route('compliance'), 'ctaSecondaryLabel' => 'Compliance'])
@endsection
