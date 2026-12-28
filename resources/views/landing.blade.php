@php
    $heroImage = file_exists(public_path('images/hero.jpg')) ? asset('images/hero.jpg') : null;

    $slides = collect(range(1, 4))->map(fn ($n) => [cms("home.slide{$n}_title"), cms("home.slide{$n}_subtitle"), cms("home.slide{$n}_body")])
        ->filter(fn ($slide) => filled($slide[0]))->values()->all();

    // Extra flagship feature slides showcasing the newest capabilities.
    $slides[] = [
        'Ask ZamSmart',
        'Instant Answers',
        'Query live payroll totals, compare two months, spot missing NRCs or TPINs, and check your 0–100 pre-flight health score in seconds.',
    ];
    $slides[] = [
        'Direct WhatsApp',
        'PDF & OTP Alerts',
        'Send password-protected PDF payslips straight to WhatsApp, gate bank changes with 6-digit OTPs, and automate approval & filing reminders.',
    ];
    $slides[] = [
        'Exit & Gratuity',
        'One-Click Settlement',
        'Automatically compute pro-rata salary, accrued leave, notice pay, fixed-term gratuity, redundancy severance, and loan deductions with Certificate of Service PDF.',
    ];

    $featureIcons = [
        'M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z',
        'M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z',
        'M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z',
        'M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z',
        'M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4',
        'M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z',
    ];
    $features = collect($featureIcons)->map(fn ($icon, $i) => [
        'title' => cms('home.feature'.($i + 1).'_title'),
        'body' => cms('home.feature'.($i + 1).'_body'),
        'icon' => $icon,
    ])->filter(fn ($f) => filled($f['title']))->values()->all();
@endphp
@extends('layouts.marketing')

@section('title', cms('home.meta_title'))
@section('description', cms('home.meta_description'))

@section('content')

    {{-- ================= HERO ================= --}}
    <section class="relative overflow-hidden bg-gradient-to-br from-navy-900 via-navy-700 to-navy-950 text-white">
        {{-- Decorative light shards --}}
        <div class="pointer-events-none absolute -left-20 top-0 h-72 w-72 bg-white/5 clip-shard-a"></div>
        <div class="pointer-events-none absolute left-[38%] top-0 h-full w-40 bg-gradient-to-b from-accent/25 to-transparent clip-shard-b"></div>
        <div class="pointer-events-none absolute left-[30%] bottom-0 h-1/2 w-56 bg-gradient-to-t from-black/20 to-transparent clip-shard-b"></div>

        {{-- Angled image panel (desktop) --}}
        <div class="hidden lg:block absolute inset-y-0 right-0 w-[58%]">
            <div class="absolute inset-0 clip-edge bg-gradient-to-b from-accent-light/80 via-accent/60 to-accent/10"></div>
            <div class="absolute inset-0 clip-panel overflow-hidden">
                @if($heroImage)
                    <img src="{{ $heroImage }}" alt="" class="h-full w-full object-cover">
                    <div class="absolute inset-0 bg-gradient-to-r from-navy-900/40 to-transparent"></div>
                @else
                    <div class="absolute inset-0 bg-gradient-to-br from-[#1a5fc4] via-[#2a78dc] to-navy-800"></div>
                    <div class="absolute inset-0 opacity-20" style="background-image:linear-gradient(rgba(255,255,255,.35) 1px,transparent 1px),linear-gradient(90deg,rgba(255,255,255,.35) 1px,transparent 1px);background-size:48px 48px;"></div>
                @endif
            </div>
            <div class="absolute right-[-60px] top-0 h-full w-48 bg-gradient-to-l from-accent/40 to-transparent clip-shard-b"></div>
        </div>

        @include('partials.marketing.nav')

        {{-- Hero content --}}
        <div class="relative z-10 max-w-7xl mx-auto px-6 lg:px-12 pt-12 lg:pt-20 pb-28 lg:min-h-[640px] grid lg:grid-cols-2 gap-12 items-start">
            <div class="relative min-h-[340px]">
                @foreach($slides as $i => [$title, $subtitle, $body])
                    <div class="slide {{ $i ? 'absolute inset-0' : 'relative' }}" data-slide="{{ $i }}" aria-hidden="{{ $i ? 'true' : 'false' }}">
                        {{-- Only the first slide is the page's H1; rotating slides use <p> so the homepage has one H1. --}}
                        @php $headingTag = $i ? 'p' : 'h1'; @endphp
                        <{{ $headingTag }} class="text-5xl sm:text-6xl lg:text-7xl font-bold leading-[1.05] tracking-tight">{{ $title }}</{{ $headingTag }}>
                        <p class="mt-2 text-4xl sm:text-5xl lg:text-[56px] font-light text-accent leading-tight">{{ $subtitle }}</p>
                        <p class="mt-8 max-w-md text-lg text-white/85 leading-relaxed">{{ $body }}</p>
                    </div>
                @endforeach

                <div class="relative mt-10 flex flex-wrap gap-6">
                    <a href="{{ route('features') }}" class="border-2 border-accent px-8 py-3 text-lg font-semibold text-accent hover:bg-accent hover:text-white transition">{{ cms('home.hero_secondary_label') }}</a>
                    <a href="{{ route('register') }}" class="bg-accent px-8 py-3 text-lg font-semibold text-white hover:bg-accent-light transition">{{ cms('home.hero_primary_label') }}</a>
                </div>
            </div>

            {{-- Dynamic per-slide visual card sitting inside the angled panel --}}
            <div class="relative mx-auto lg:mx-0 lg:justify-self-end lg:mt-6 lg:mr-4 w-full max-w-sm min-h-[390px]">
                {{-- Visual 0: Approved Payslip --}}
                <div class="slide keep-left" data-visual="0" aria-hidden="false">
                    <div class="bg-white text-slate-800 shadow-2xl shadow-navy-950/50 p-6">
                        <div class="flex items-center justify-between gap-4 pb-4 border-b border-slate-100">
                            <div>
                                <p class="text-xs uppercase tracking-widest text-slate-400">Payslip</p>
                                <p class="text-lg font-semibold text-navy-900">Sample Employee</p>
                            </div>
                            <span class="bg-emerald-50 text-emerald-700 text-xs font-semibold px-2.5 py-1 shrink-0">Approved</span>
                        </div>
                        <dl class="divide-y divide-slate-100 text-[15px] tabular-nums">
                            <div class="flex justify-between gap-4 py-2.5"><dt class="text-slate-500">Basic salary</dt><dd class="font-semibold">K 12,000.00</dd></div>
                            <div class="flex justify-between gap-4 py-2.5"><dt class="text-slate-500">Housing allowance</dt><dd class="font-semibold">K 3,000.00</dd></div>
                            <div class="flex justify-between gap-4 py-2.5"><dt class="text-slate-500">PAYE</dt><dd class="text-rose-600">− K 3,176.00</dd></div>
                            <div class="flex justify-between gap-4 py-2.5"><dt class="text-slate-500">NAPSA (5%)</dt><dd class="text-rose-600">− K 750.00</dd></div>
                            <div class="flex justify-between gap-4 py-2.5"><dt class="text-slate-500">NHIMA (1%)</dt><dd class="text-rose-600">− K 120.00</dd></div>
                        </dl>
                        <div class="mt-2 flex justify-between items-baseline gap-4 bg-navy-900 text-white px-4 py-4">
                            <span class="text-sm font-semibold text-accent-light uppercase tracking-wider">Net pay</span>
                            <span class="text-2xl font-bold tabular-nums">K 10,954.00</span>
                        </div>
                        <div class="mt-3 flex items-center justify-between text-[11px] text-slate-500">
                            <span>QR &amp; code verified</span>
                            <a href="{{ route('payslips.verify.form') }}" class="font-semibold text-accent hover:text-navy-900 transition">Verify a payslip →</a>
                        </div>
                    </div>
                </div>

                {{-- Visual 1: Smart Statutory & Compliance --}}
                <div class="slide keep-left absolute inset-0" data-visual="1" aria-hidden="true">
                    <div class="bg-white text-slate-800 shadow-2xl shadow-navy-950/50 p-6 space-y-4">
                        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                            <div>
                                <p class="text-[11px] uppercase tracking-widest text-slate-400">Compliance Check</p>
                                <p class="text-lg font-semibold text-navy-900">ZRA · NAPSA · NHIMA</p>
                            </div>
                            <span class="bg-teal-50 text-teal-800 text-xs font-bold px-2.5 py-1">96 / 100</span>
                        </div>
                        <div class="w-full h-2 bg-slate-100 overflow-hidden"><div class="h-full bg-accent" style="width:96%"></div></div>
                        <div class="space-y-2.5 text-sm">
                            <div class="flex items-center justify-between"><span class="text-slate-600">Minimum wage floor</span><span class="text-emerald-700 font-semibold">Pass</span></div>
                            <div class="flex items-center justify-between"><span class="text-slate-600">NAPSA ceiling applied</span><span class="text-emerald-700 font-semibold">Pass</span></div>
                            <div class="flex items-center justify-between"><span class="text-slate-600">ECA s.68 consent</span><span class="text-emerald-700 font-semibold">Verified</span></div>
                            <div class="flex items-center justify-between"><span class="text-slate-600">Duplicate bank check</span><span class="text-emerald-700 font-semibold">Clear</span></div>
                        </div>
                        <div class="bg-navy-900 text-white px-4 py-3 flex items-center justify-between text-xs">
                            <span class="text-accent-light font-semibold">Due 10th of month</span>
                            <span>Auto-reminded</span>
                        </div>
                    </div>
                </div>

                {{-- Visual 2: Approvals & Payment Files --}}
                <div class="slide keep-left absolute inset-0" data-visual="2" aria-hidden="true">
                    <div class="bg-white text-slate-800 shadow-2xl shadow-navy-950/50 p-6 space-y-4">
                        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                            <div>
                                <p class="text-[11px] uppercase tracking-widest text-slate-400">Payment Files</p>
                                <p class="text-lg font-semibold text-navy-900">Ready to Disburse</p>
                            </div>
                            <span class="bg-emerald-50 text-emerald-700 text-xs font-semibold px-2.5 py-1">All Ready</span>
                        </div>
                        <div class="space-y-2.5 text-sm tabular-nums">
                            <div class="flex items-center justify-between bg-slate-50 px-3 py-2.5"><span class="font-medium text-slate-700">Zanaco / FNB / Stanbic</span><span class="font-bold text-navy-900">K 184,200</span></div>
                            <div class="flex items-center justify-between bg-slate-50 px-3 py-2.5"><span class="font-medium text-slate-700">Airtel Money (097/057)</span><span class="font-bold text-navy-900">K 42,500</span></div>
                            <div class="flex items-center justify-between bg-slate-50 px-3 py-2.5"><span class="font-medium text-slate-700">MTN MoMo (096/056)</span><span class="font-bold text-navy-900">K 31,800</span></div>
                            <div class="flex items-center justify-between bg-slate-50 px-3 py-2.5"><span class="font-medium text-slate-700">Zamtel Kwacha (095/055)</span><span class="font-bold text-navy-900">K 12,400</span></div>
                        </div>
                        <div class="bg-navy-900 text-white px-4 py-3 text-center text-xs font-semibold uppercase tracking-wider">17 BOZ Banks · Auto Sort &amp; SWIFT</div>
                    </div>
                </div>

                {{-- Visual 3: Employee Self-Service Portal --}}
                <div class="slide keep-left absolute inset-0" data-visual="3" aria-hidden="true">
                    <div class="bg-white text-slate-800 shadow-2xl shadow-navy-950/50 p-6 space-y-4">
                        <div class="flex items-center gap-3 border-b border-slate-100 pb-3">
                            <div class="h-10 w-10 bg-navy-900 text-white font-bold text-sm flex items-center justify-center">BM</div>
                            <div>
                                <p class="text-sm font-bold text-navy-900">Bwalya Mutale</p>
                                <p class="text-xs text-slate-500">Employee Portal · Mobile PWA</p>
                            </div>
                        </div>
                        <div class="grid grid-cols-2 gap-2.5 text-center">
                            <div class="bg-slate-50 p-3"><p class="text-[10px] uppercase text-slate-400 font-semibold">Leave Left</p><p class="text-base font-bold text-navy-900">14.0 d</p></div>
                            <div class="bg-slate-50 p-3"><p class="text-[10px] uppercase text-slate-400 font-semibold">YTD Net</p><p class="text-base font-bold text-navy-900">K 124k</p></div>
                        </div>
                        <div class="space-y-2 text-xs">
                            <div class="flex items-center justify-between border border-slate-200 px-3 py-2"><span class="font-medium text-slate-700">Employment Letter PDF</span><span class="text-accent font-semibold">Download</span></div>
                            <div class="flex items-center justify-between border border-slate-200 px-3 py-2"><span class="font-medium text-slate-700">2026 P9 Tax Certificate</span><span class="text-accent font-semibold">Download</span></div>
                            <div class="flex items-center justify-between border border-slate-200 px-3 py-2"><span class="font-medium text-slate-700">PDF Unlock Code</span><span class="text-emerald-700 font-semibold">Locked</span></div>
                        </div>
                    </div>
                </div>

                {{-- Visual 4: Ask ZamSmart Assistant --}}
                <div class="slide keep-left absolute inset-0" data-visual="4" aria-hidden="true">
                    <div class="bg-white text-slate-800 shadow-2xl shadow-navy-950/50 p-6 space-y-4">
                        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                            <p class="text-base font-bold text-navy-900">Ask ZamSmart</p>
                            <span class="bg-sky-50 text-accent text-[11px] font-semibold px-2 py-0.5">Live Data</span>
                        </div>
                        <div class="bg-slate-100 px-3.5 py-2.5 text-xs text-slate-700 font-medium">“How much PAYE &amp; NAPSA do we owe?”</div>
                        <div class="bg-navy-900 text-white p-4 space-y-2 text-xs tabular-nums">
                            <div class="flex justify-between"><span class="text-white/70">ZRA PAYE</span><span class="font-bold">K 42,180.00</span></div>
                            <div class="flex justify-between"><span class="text-white/70">NAPSA (10%)</span><span class="font-bold">K 18,450.00</span></div>
                            <div class="flex justify-between"><span class="text-white/70">NHIMA (2%)</span><span class="font-bold">K 3,240.00</span></div>
                            <div class="border-t border-white/15 pt-2 flex justify-between text-accent-light font-bold"><span>Total Due</span><span>K 63,870.00</span></div>
                        </div>
                        <p class="text-[11px] text-slate-500">Zero guesswork · Instant answers from your real payroll.</p>
                    </div>
                </div>

                {{-- Visual 5: Direct WhatsApp PDF & OTP --}}
                <div class="slide keep-left absolute inset-0" data-visual="5" aria-hidden="true">
                    <div class="bg-white text-slate-800 shadow-2xl shadow-navy-950/50 p-6 space-y-3">
                        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                            <p class="text-base font-bold text-navy-900">WhatsApp Delivery</p>
                            <span class="bg-emerald-50 text-emerald-700 text-[11px] font-semibold px-2 py-0.5">WaAPI Live</span>
                        </div>
                        <div class="bg-emerald-50 border border-emerald-200 p-3.5 text-xs space-y-1.5">
                            <p class="font-bold text-navy-900">Payslip — December 2026.pdf</p>
                            <p class="text-slate-600">Gross: K 18,000.00 · Ded: K 5,166.00</p>
                            <p class="font-bold text-emerald-800">Net Pay: ZMW 12,834.00</p>
                            <p class="text-[11px] text-slate-500 pt-1">Protected PDF · Open with your unlock code</p>
                        </div>
                        <div class="flex items-center justify-between bg-slate-50 px-3 py-2 text-xs">
                            <span class="text-slate-600">Bank Change OTP</span>
                            <span class="font-mono font-bold text-navy-900">482 • 910</span>
                        </div>
                    </div>
                </div>

                {{-- Visual 6: Exit & Gratuity Settlement --}}
                <div class="slide keep-left absolute inset-0" data-visual="6" aria-hidden="true">
                    <div class="bg-white text-slate-800 shadow-2xl shadow-navy-950/50 p-6 space-y-3">
                        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                            <div>
                                <p class="text-[11px] uppercase tracking-widest text-slate-400">ECA No. 3 of 2019</p>
                                <p class="text-base font-bold text-navy-900">Final Settlement</p>
                            </div>
                            <span class="bg-sky-50 text-navy-900 text-[11px] font-semibold px-2 py-0.5">PDF Ready</span>
                        </div>
                        <dl class="divide-y divide-slate-100 text-xs tabular-nums">
                            <div class="flex justify-between py-2"><dt class="text-slate-500">Pro-rata Salary</dt><dd class="font-semibold">K 10,000.00</dd></div>
                            <div class="flex justify-between py-2"><dt class="text-slate-500">Accrued Leave Payout</dt><dd class="font-semibold">K 11,000.00</dd></div>
                            <div class="flex justify-between py-2"><dt class="text-slate-500">Fixed-Term Gratuity (25%)</dt><dd class="font-semibold">K 66,000.00</dd></div>
                            <div class="flex justify-between py-2"><dt class="text-rose-600">Less: Active Loan</dt><dd class="text-rose-600 font-semibold">− K 2,500.00</dd></div>
                        </dl>
                        <div class="bg-navy-900 text-white px-4 py-3 flex justify-between items-baseline tabular-nums">
                            <span class="text-xs text-accent-light font-semibold uppercase">Net Payable</span>
                            <span class="text-lg font-bold">K 84,500.00</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Slider dots --}}
        <div class="absolute bottom-8 left-1/2 z-20 -translate-x-1/2 flex items-center gap-5" role="tablist" aria-label="Hero highlights">
            @foreach($slides as $i => $slide)
                <button type="button" data-dot="{{ $i }}" aria-label="Show highlight {{ $i + 1 }}"
                    class="h-2 w-2 rounded-full bg-accent transition-all"></button>
            @endforeach
        </div>
    </section>

    {{-- ================= FEATURES ================= --}}
    <section id="features" class="bg-white">
        <div class="max-w-7xl mx-auto px-6 lg:px-12 py-24">
            <div class="max-w-2xl">
                <p class="flex items-center gap-3 text-sm font-semibold uppercase tracking-widest text-accent">
                    <span class="h-3 w-3 bg-accent"></span> Features
                </p>
                <h2 class="mt-4 text-4xl font-bold tracking-tight text-navy-900">{{ cms('home.features_heading') }} <span class="font-light text-accent">{{ cms('home.features_heading_accent') }}</span></h2>
                <p class="mt-4 text-lg text-slate-600">{{ cms('home.features_intro') }}</p>
            </div>

            <div class="mt-14 grid sm:grid-cols-2 lg:grid-cols-3 gap-px bg-slate-200 border border-slate-200">
                @foreach($features as $feature)
                    <div class="group bg-white p-8 hover:bg-navy-900 transition-colors duration-300">
                        <span class="inline-flex h-12 w-12 items-center justify-center bg-accent/10 text-accent group-hover:bg-accent group-hover:text-white transition">
                            <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $feature['icon'] }}"/></svg>
                        </span>
                        <h3 class="mt-6 text-lg font-semibold text-navy-900 group-hover:text-white transition">{{ $feature['title'] }}</h3>
                        <p class="mt-2 text-slate-600 leading-relaxed group-hover:text-white/75 transition">{{ $feature['body'] }}</p>
                    </div>
                @endforeach
            </div>
            <a href="{{ route('features') }}" class="mt-12 inline-flex items-center gap-2 text-lg font-semibold text-accent hover:text-navy-900 transition">Explore all features <span aria-hidden="true">→</span></a>
        </div>
    </section>

    {{-- ================= HOW IT WORKS ================= --}}
    <section id="how-it-works" class="relative overflow-hidden bg-gradient-to-br from-navy-900 via-navy-800 to-navy-950 text-white">
        <div class="pointer-events-none absolute right-[10%] top-0 h-full w-64 bg-gradient-to-b from-accent/20 to-transparent clip-shard-b"></div>
        <div class="relative max-w-7xl mx-auto px-6 lg:px-12 py-24">
            <div class="max-w-2xl">
                <p class="flex items-center gap-3 text-sm font-semibold uppercase tracking-widest text-accent">
                    <span class="h-3 w-3 bg-accent"></span> How it works
                </p>
                <h2 class="mt-4 text-4xl font-bold tracking-tight">{{ cms('home.steps_heading') }} <span class="font-light text-accent">{{ cms('home.steps_heading_accent') }}</span></h2>
            </div>
            <ol class="mt-16 grid md:grid-cols-3 gap-12">
                @foreach(collect(range(1, 3))->map(fn ($n) => [cms("home.step{$n}_title"), cms("home.step{$n}_body")]) as $i => [$title, $body])
                    <li>
                        <span class="text-5xl font-light text-accent tabular-nums">0{{ $i + 1 }}</span>
                        <div class="mt-4 mx-auto md:mx-0 h-0.5 w-12 bg-accent"></div>
                        <h3 class="mt-6 text-xl font-semibold">{{ $title }}</h3>
                        <p class="mt-2 text-white/75 leading-relaxed">{{ $body }}</p>
                    </li>
                @endforeach
            </ol>
            <a href="{{ route('how-it-works') }}" class="mt-12 inline-flex items-center gap-2 text-lg font-semibold text-accent hover:text-accent-light transition">See the full workflow <span aria-hidden="true">→</span></a>
        </div>
    </section>

    {{-- ================= COMPLIANCE ================= --}}
    <section id="compliance" class="bg-slate-50">
        <div class="max-w-7xl mx-auto px-6 lg:px-12 py-20">
            <p class="text-center text-sm font-semibold uppercase tracking-widest text-slate-400">{{ cms('home.compliance_label') }}</p>
            <div class="mt-10 grid grid-cols-2 md:grid-cols-4 gap-3 sm:gap-6">
                @foreach([
                    ['ZRA', 'PAYE returns'],
                    ['NAPSA', 'Pension contributions'],
                    ['NHIMA', 'Health insurance'],
                    ['Employment Code', 'Act No. 3 of 2019'],
                ] as [$name, $label])
                    <div class="keep-left border-l-4 border-accent bg-white px-3.5 sm:px-6 py-4 sm:py-6 shadow-sm">
                        <p class="text-base sm:text-xl font-bold text-navy-900 leading-snug">{{ $name }}</p>
                        <p class="mt-1 text-xs sm:text-sm text-slate-500">{{ $label }}</p>
                    </div>
                @endforeach
            </div>
            <div class="text-center">
            <a href="{{ route('compliance') }}" class="mt-12 inline-flex items-center gap-2 text-lg font-semibold text-accent hover:text-navy-900 transition">View statutory rates & rules <span aria-hidden="true">→</span></a>
            </div>
        </div>
    </section>

    @include('partials.marketing.cta')
@endsection

@push('scripts')
    <script>
        (function () {
            const slides = document.querySelectorAll('[data-slide]');
            const visuals = document.querySelectorAll('[data-visual]');
            const dots = document.querySelectorAll('[data-dot]');
            let current = 0, timer;

            function show(index) {
                current = index;
                slides.forEach((s, i) => s.setAttribute('aria-hidden', i === index ? 'false' : 'true'));
                visuals.forEach((v, i) => v.setAttribute('aria-hidden', i === index ? 'false' : 'true'));
                dots.forEach((d, i) => {
                    d.classList.toggle('h-3.5', i === index);
                    d.classList.toggle('w-3.5', i === index);
                    d.classList.toggle('bg-white', i === index);
                    d.classList.toggle('bg-accent', i !== index);
                    d.setAttribute('aria-selected', i === index);
                });
            }

            function start() {
                clearInterval(timer);
                if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
                timer = setInterval(() => show((current + 1) % slides.length), 6000);
            }

            dots.forEach((d, i) => d.addEventListener('click', () => { show(i); start(); }));
            show(0);
            start();
        })();
    </script>
@endpush
