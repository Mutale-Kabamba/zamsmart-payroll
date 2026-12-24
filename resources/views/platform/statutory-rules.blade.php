@extends('layouts.platform')
@section('title', 'Statutory Rules')

@section('content')
    <p class="flex items-center gap-3 text-sm font-semibold uppercase tracking-widest text-accent"><span class="h-3 w-3 bg-accent"></span> National rates</p>
    <h1 class="mt-2 text-3xl font-bold text-navy-900">Statutory <span class="font-light text-accent">rules.</span></h1>
    <p class="mt-2 max-w-3xl text-slate-600">PAYE bands, NAPSA, NHIMA and minimum wages shared by every employer. Each payroll run uses the version in force on its pay date; employers see these rates read-only.</p>

    <div class="mt-8 max-w-3xl">
        @if($activeRule)
            @include('statutory._editor')
        @else
            <div class="bg-white border border-slate-200 p-6">
                <h2 class="text-lg font-semibold text-navy-900">No statutory rule set yet</h2>
                <p class="mt-2 text-slate-600">Employers can't run payroll until a rule set is in force. Install the official Zambian rates, then review and edit them here:</p>
                <ul class="mt-3 space-y-1 text-sm text-slate-600">
                    <li>• <strong class="text-navy-900">2025/2026</strong> — PAYE 0% / 20% / 30% / 37%, NAPSA 5% + 5% (ceiling K37,236), NHIMA 1% + 1%, in force to 31 Dec 2026</li>
                    <li>• <strong class="text-navy-900">2027 (Proposed)</strong> — same, plus a 39.5% band above K37,000, from 1 Jan 2027</li>
                </ul>
                <form method="POST" action="{{ route('platform.statutory-rules.install-defaults') }}" class="mt-5">
                    @csrf
                    <button class="bg-accent px-5 py-2.5 font-semibold text-white hover:bg-accent-light transition">Install default Zambian rule sets</button>
                </form>
            </div>
        @endif
    </div>
@endsection
