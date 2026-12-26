@extends('layouts.platform')
@section('title', 'Statutory Rules')

@section('content')
    <p class="flex items-center gap-3 text-sm font-semibold uppercase tracking-widest text-accent"><span class="h-3 w-3 bg-accent"></span> National rates</p>
    <h1 class="mt-2 text-3xl font-bold text-navy-900">Statutory <span class="font-light text-accent">rules.</span></h1>
    <p class="mt-2 max-w-3xl text-slate-600">PAYE bands, NAPSA, NHIMA and minimum wages shared by every employer. Each payroll run uses the version in force on its pay date; employers see these rates read-only.</p>

    <div class="mt-8 max-w-4xl" x-data="{ tab: 'tax' }">
        @if($activeRule)
            <div class="mb-5 flex flex-wrap gap-2 border-b border-slate-200 pb-3 text-xs font-semibold">
                <button type="button" @click="tab = 'tax'"
                        :class="tab === 'tax' ? 'bg-navy-900 text-white' : 'bg-white border border-slate-200 text-slate-600 hover:border-accent'"
                        class="px-3.5 py-2 rounded-lg transition">
                    Tax &amp; Levies (PAYE / NAPSA / NHIMA / SDL)
                </button>
                <button type="button" @click="tab = 'wages'"
                        :class="tab === 'wages' ? 'bg-navy-900 text-white' : 'bg-white border border-slate-200 text-slate-600 hover:border-accent'"
                        class="px-3.5 py-2 rounded-lg transition">
                    Minimum Wage Schedules (SI 48 / 50 / 3)
                </button>
                <button type="button" @click="tab = 'hours'"
                        :class="tab === 'hours' ? 'bg-navy-900 text-white' : 'bg-white border border-slate-200 text-slate-600 hover:border-accent'"
                        class="px-3.5 py-2 rounded-lg transition">
                    Hours, Night Shift &amp; WHT
                </button>
            </div>

            <div x-show="tab === 'tax'" x-cloak>
                @include('statutory._editor')
            </div>

            <div x-show="tab === 'wages'" x-cloak class="bg-white rounded-xl border border-slate-200 p-6">
                <div class="mb-4">
                    <h2 class="text-base font-bold text-slate-900">Minimum Wage Schedules (ECA No. 3 of 2019)</h2>
                    <p class="text-xs text-slate-500">Reference statutory orders applied to all employers unless overridden by an active JIC/CBA scale or marked Exempt.</p>
                </div>
                <div class="overflow-x-auto border border-slate-100 rounded-lg">
                    <table class="w-full text-xs text-left">
                        <thead class="bg-slate-50 uppercase text-slate-500 border-b border-slate-200">
                            <tr>
                                <th class="px-3 py-2">Sector / Grade</th>
                                <th class="px-3 py-2 text-right">Monthly (K)</th>
                                <th class="px-3 py-2 text-right">Hourly (K)</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($activeRule->wageSchedules() as $sectorKey => $grades)
                                <tr class="bg-sky-50/60">
                                    <td colspan="3" class="px-3 py-1.5 font-bold text-navy-900 text-[11px] uppercase tracking-wide">
                                        {{ \App\Support\StatutoryWageSchedule::SECTORS[$sectorKey] ?? ucfirst($sectorKey) }}
                                    </td>
                                </tr>
                                @foreach($grades as $gradeKey => $row)
                                    <tr>
                                        <td class="px-3 py-1.5 text-slate-700">{{ $row['label'] ?? $gradeKey }}</td>
                                        <td class="px-3 py-1.5 text-right tabular-nums font-semibold">{{ number_format((float) ($row['monthly'] ?? 0), 2) }}</td>
                                        <td class="px-3 py-1.5 text-right tabular-nums text-slate-600">{{ isset($row['hourly']) && $row['hourly'] !== null ? number_format((float) $row['hourly'], 2) : '—' }}</td>
                                    </tr>
                                @endforeach
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <div x-show="tab === 'hours'" x-cloak class="bg-white rounded-xl border border-slate-200 p-6">
                <h2 class="text-base font-bold text-slate-900 mb-1">Standard Hours, Night Shift &amp; WHT</h2>
                <p class="text-xs text-slate-500 mb-4">Quick snapshot of active hours divisors and shift multipliers in force for {{ $activeRule->name }}.</p>
                <dl class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-sm">
                    <div class="rounded-lg border border-slate-200 bg-slate-50 p-3.5">
                        <dt class="text-xs text-slate-500">General / Other Hours Divisor</dt>
                        <dd class="text-xl font-bold text-navy-900 mt-1">{{ number_format($activeRule->standard_monthly_hours ?: 208, 0) }} hrs/mo</dd>
                    </div>
                    <div class="rounded-lg border border-slate-200 bg-slate-50 p-3.5">
                        <dt class="text-xs text-slate-500">Shop Workers Hours Divisor</dt>
                        <dd class="text-xl font-bold text-navy-900 mt-1">{{ number_format($activeRule->shop_standard_monthly_hours ?: 195, 0) }} hrs/mo</dd>
                    </div>
                    <div class="rounded-lg border border-slate-200 bg-slate-50 p-3.5">
                        <dt class="text-xs text-slate-500">Night Shift Differential (18:00–06:00)</dt>
                        <dd class="text-xl font-bold text-navy-900 mt-1">+{{ number_format(($activeRule->night_shift_multiplier ?? 0.15) * 100, 0) }}%</dd>
                    </div>
                    <div class="rounded-lg border border-slate-200 bg-slate-50 p-3.5">
                        <dt class="text-xs text-slate-500">Normal / Holiday Overtime</dt>
                        <dd class="text-xl font-bold text-navy-900 mt-1">{{ number_format($activeRule->overtime_normal_multiplier, 1) }}× / {{ number_format($activeRule->overtime_holiday_multiplier, 1) }}×</dd>
                    </div>
                    <div class="rounded-lg border border-slate-200 bg-slate-50 p-3.5">
                        <dt class="text-xs text-slate-500">WHT (Resident / Non-Res)</dt>
                        <dd class="text-xl font-bold text-navy-900 mt-1">{{ number_format(($activeRule->wht_rate ?? 0) * 100, 1) }}% / {{ number_format(($activeRule->wht_rate_non_resident ?? 0) * 100, 1) }}%</dd>
                    </div>
                </dl>
            </div>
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
