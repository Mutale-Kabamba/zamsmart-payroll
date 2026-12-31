@extends('layouts.marketing')
@section('title', 'Launch Countdown — 4 March 2027 | ZamSmart Payroll')
@section('description', 'Counting down to the full public launch of ZamSmart Payroll on 4 March 2027. Meet our contributors and share your HR, finance, or payroll expertise to shape the build.')

@section('content')
<div x-data="{
    target: new Date('2027-03-04T00:00:00+02:00').getTime(),
    days: 0, hours: 0, minutes: 0, seconds: 0, launched: false,
    slide: 0,
    total: {{ $contributors->count() }},
    timer: null,
    sliderTimer: null,
    modalOpen: {{ $errors->any() ? 'true' : 'false' }},
    tick() {
        const diff = this.target - Date.now();
        if (diff <= 0) {
            this.launched = true;
            this.days = this.hours = this.minutes = this.seconds = 0;
            return;
        }
        this.days = Math.floor(diff / 86400000);
        this.hours = Math.floor((diff % 86400000) / 3600000);
        this.minutes = Math.floor((diff % 3600000) / 60000);
        this.seconds = Math.floor((diff % 60000) / 1000);
    },
    pad(n) { return String(n).padStart(2, '0'); },
    next() { if (this.total > 0) this.slide = (this.slide + 1) % this.total; },
    prev() { if (this.total > 0) this.slide = (this.slide - 1 + this.total) % this.total; },
    init() {
        this.tick();
        this.timer = setInterval(() => this.tick(), 1000);
        if (this.total > 1) {
            this.sliderTimer = setInterval(() => this.next(), 5000);
        }
    }
}" @keydown.escape.window="modalOpen = false">

    {{-- Hero & Live Countdown --}}
    <section class="relative overflow-hidden bg-gradient-to-br from-navy-950 via-navy-900 to-[#0d3b7d] text-white py-20 lg:py-28">
        <div class="pointer-events-none absolute -right-24 -top-24 h-96 w-96 rounded-full bg-accent/15 blur-3xl"></div>
        <div class="pointer-events-none absolute -left-24 bottom-0 h-80 w-80 rounded-full bg-sky-400/10 blur-3xl"></div>

        <div class="relative max-w-5xl mx-auto px-6 lg:px-12 text-center">
            <span class="inline-flex items-center gap-2 rounded-full border border-accent/40 bg-accent/10 px-4 py-1.5 text-xs font-semibold uppercase tracking-[0.18em] text-accent">
                <span class="h-2 w-2 rounded-full bg-accent animate-pulse"></span>
                Launching 4 March 2027
            </span>

            <h1 class="mt-6 text-4xl sm:text-5xl lg:text-6xl font-bold tracking-tight leading-tight">
                Building Zambia's Smartest<br>
                <span class="text-accent font-light">Payroll &amp; HR Platform.</span>
            </h1>
            <p class="mt-5 max-w-2xl mx-auto text-base lg:text-lg text-white/75 leading-relaxed">
                Crafted with real Zambian HR leaders, chartered accountants, and payroll practitioners. We go fully live on <strong class="text-white">4 March 2027</strong>.
            </p>

            @if(session('success'))
                <div class="mt-6 max-w-xl mx-auto rounded-xl border border-emerald-400/40 bg-emerald-500/15 px-5 py-3 text-sm text-emerald-100 font-medium">
                    {{ session('success') }}
                </div>
            @endif

            {{-- Live Countdown Cards --}}
            <div class="mt-12 grid grid-cols-2 sm:grid-cols-4 gap-4 max-w-3xl mx-auto" x-show="!launched">
                <div class="rounded-2xl border border-white/15 bg-white/5 backdrop-blur-md p-6">
                    <div class="text-4xl sm:text-5xl font-bold tabular-nums text-white" x-text="days">0</div>
                    <div class="mt-2 text-xs font-semibold uppercase tracking-widest text-white/60">Days</div>
                </div>
                <div class="rounded-2xl border border-white/15 bg-white/5 backdrop-blur-md p-6">
                    <div class="text-4xl sm:text-5xl font-bold tabular-nums text-white" x-text="pad(hours)">00</div>
                    <div class="mt-2 text-xs font-semibold uppercase tracking-widest text-white/60">Hours</div>
                </div>
                <div class="rounded-2xl border border-white/15 bg-white/5 backdrop-blur-md p-6">
                    <div class="text-4xl sm:text-5xl font-bold tabular-nums text-white" x-text="pad(minutes)">00</div>
                    <div class="mt-2 text-xs font-semibold uppercase tracking-widest text-white/60">Minutes</div>
                </div>
                <div class="rounded-2xl border border-accent/40 bg-accent/10 backdrop-blur-md p-6">
                    <div class="text-4xl sm:text-5xl font-bold tabular-nums text-accent" x-text="pad(seconds)">00</div>
                    <div class="mt-2 text-xs font-semibold uppercase tracking-widest text-accent/80">Seconds</div>
                </div>
            </div>

            <div x-show="launched" x-cloak class="mt-12 inline-block rounded-2xl border border-emerald-400/40 bg-emerald-500/15 px-8 py-5 text-2xl font-bold text-emerald-200">
                ZamSmart Payroll is Live!
            </div>

            <div class="mt-12 flex flex-wrap items-center justify-center gap-4">
                <button type="button" @click="modalOpen = true"
                        class="inline-flex items-center gap-2 rounded-xl bg-accent hover:bg-sky-400 text-navy-950 font-bold text-sm px-7 py-3.5 shadow-lg shadow-accent/25 transition">
                    + Add to the Build
                </button>
                <a href="{{ route('contributors.index') }}"
                   class="inline-flex items-center gap-2 rounded-xl border border-white/30 hover:border-white text-white font-semibold text-sm px-6 py-3.5 transition">
                    View All Contributors &rarr;
                </a>
            </div>
        </div>
    </section>

    {{-- Minimal Contributor Slider --}}
    @if($contributors->isNotEmpty())
        <section class="py-16 lg:py-20 bg-slate-50 border-t border-slate-200">
            <div class="max-w-4xl mx-auto px-6 lg:px-12">
                <div class="flex items-end justify-between gap-4 mb-8">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-[0.18em] text-accent">Built With Practitioners</p>
                        <h2 class="mt-1 text-2xl sm:text-3xl font-bold text-navy-950">Professionals Shaping ZamSmart</h2>
                    </div>
                    @if($contributors->count() > 1)
                        <div class="flex items-center gap-2 shrink-0">
                            <button type="button" @click="prev()" aria-label="Previous contributor"
                                    class="h-9 w-9 rounded-full border border-slate-300 bg-white text-slate-700 hover:border-navy-950 hover:text-navy-950 transition flex items-center justify-center">
                                &larr;
                            </button>
                            <button type="button" @click="next()" aria-label="Next contributor"
                                    class="h-9 w-9 rounded-full border border-slate-300 bg-white text-slate-700 hover:border-navy-950 hover:text-navy-950 transition flex items-center justify-center">
                                &rarr;
                            </button>
                        </div>
                    @endif
                </div>

                <div class="relative min-h-[168px]">
                    @foreach($contributors as $idx => $c)
                        <div x-show="slide === {{ $idx }}"
                             x-transition:enter="transition ease-out duration-300"
                             x-transition:enter-start="opacity-0 translate-y-2"
                             x-transition:enter-end="opacity-100 translate-y-0"
                             class="rounded-2xl border border-slate-200 bg-white p-6 sm:p-8 shadow-sm">
                            <div class="flex flex-col sm:flex-row sm:items-start gap-5">
                                @if($avatar = $c->avatarUrl())
                                    <img src="{{ $avatar }}" alt="{{ $c->name }}" class="h-16 w-16 rounded-full object-cover ring-2 ring-accent/40 shrink-0">
                                @else
                                    <div class="h-16 w-16 rounded-full bg-navy-950 text-white flex items-center justify-center font-bold text-lg ring-2 ring-accent/40 shrink-0">
                                        {{ $c->initials() }}
                                    </div>
                                @endif
                                <div class="min-w-0 flex-1">
                                    <div class="flex items-center gap-1.5 flex-wrap">
                                        <h3 class="text-lg font-bold text-slate-900">{{ $c->name }}</h3>
                                        @if($c->is_featured)
                                            <svg class="h-4 w-4 text-accent shrink-0" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2l2.4 2.1 3.2-.3 1.2 3 2.9 1.5-.8 3.1 1.6 2.8-2.2 2.3.1 3.2-3.1.8-1.6 2.8-3-1.2-3 1.2-1.6-2.8-3.1-.8.1-3.2-2.2-2.3 1.6-2.8-.8-3.1 2.9-1.5 1.2-3 3.2.3L12 2zm-1.1 13.7l5.3-5.3-1.4-1.4-3.9 3.9-1.8-1.8-1.4 1.4 3.2 3.2z"/></svg>
                                        @endif
                                    </div>
                                    <p class="text-xs font-medium text-slate-500">
                                        {{ $c->role_title }}@if($c->organization) <span class="text-slate-300 mx-1">|</span> {{ $c->organization }}@endif
                                    </p>
                                    <p class="mt-3 text-sm text-slate-600 leading-relaxed">
                                        {{ $c->contribution ?: 'Contributing expertise to make Zambian payroll simple, accurate, and compliant.' }}
                                    </p>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                @if($contributors->count() > 1)
                    <div class="mt-5 flex items-center justify-center gap-2">
                        @foreach($contributors as $idx => $c)
                            <button type="button" @click="slide = {{ $idx }}" aria-label="Go to {{ $c->name }}"
                                    :class="slide === {{ $idx }} ? 'w-6 bg-navy-950' : 'w-2 bg-slate-300 hover:bg-slate-400'"
                                    class="h-2 rounded-full transition-all duration-300"></button>
                        @endforeach
                    </div>
                @endif

                <div class="mt-10 text-center">
                    <button type="button" @click="modalOpen = true"
                            class="inline-flex items-center gap-2 rounded-xl bg-navy-950 hover:bg-navy-900 text-white font-semibold text-sm px-6 py-3 transition">
                        Are you in HR, Finance, Tax or Tech? Add to the Build &rarr;
                    </button>
                </div>
            </div>
        </section>
    @endif

    {{-- Popup Modal: Add to the Build --}}
    <div x-show="modalOpen" x-cloak
         x-transition.opacity
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-navy-950/70 backdrop-blur-sm">
        <div @click.away="modalOpen = false"
             class="relative w-full max-w-lg rounded-2xl bg-white shadow-2xl border border-slate-200 p-6 sm:p-8 max-h-[90vh] overflow-y-auto">
            <button type="button" @click="modalOpen = false" aria-label="Close"
                    class="absolute right-4 top-4 h-8 w-8 rounded-full text-slate-400 hover:bg-slate-100 hover:text-slate-700 flex items-center justify-center text-lg">
                &times;
            </button>

            <p class="text-xs font-semibold uppercase tracking-widest text-accent">Shape ZamSmart</p>
            <h2 class="mt-1 text-2xl font-bold text-navy-950">Add to the Build</h2>
            <p class="mt-1 text-sm text-slate-500">Share a compliance tip, workflow challenge, feature idea, or offer to review before our 4 March 2027 launch.</p>

            @if($errors->any())
                <div class="mt-4 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-xs text-red-700">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('countdown.contribute') }}" class="mt-5 space-y-3.5">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Full Name *</label>
                        <input name="name" value="{{ old('name') }}" required placeholder="e.g. Chanda Mulenga"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-accent focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Email *</label>
                        <input name="email" type="email" value="{{ old('email') }}" required placeholder="you@company.co.zm"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-accent focus:outline-none">
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Phone / WhatsApp</label>
                        <input name="phone" value="{{ old('phone') }}" placeholder="+260 977 000 000"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-accent focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Role / Organization</label>
                        <input name="company" value="{{ old('company') }}" placeholder="e.g. HR Manager | Acme Ltd"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-accent focus:outline-none">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Your Contribution / Feedback *</label>
                    <textarea name="message" rows="4" required placeholder="Tell us what workflow, rule, report, or feature would make ZamSmart even better for Zambia…"
                              class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-accent focus:outline-none">{{ old('message') }}</textarea>
                </div>
                <button type="submit" class="w-full rounded-lg bg-navy-950 hover:bg-navy-900 text-white font-bold text-sm py-3 transition">
                    Submit Contribution &rarr;
                </button>
            </form>
        </div>
    </div>
</div>
@endsection
