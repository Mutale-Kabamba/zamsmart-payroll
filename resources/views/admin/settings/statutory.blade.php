@extends('layouts.app')

@section('title', 'Statutory Rules & Wages — ZamSmart Payroll')

@section('content')
<div class="mb-6">
    <p class="text-[11px] font-bold uppercase tracking-widest text-accent">Settings</p>
    <h1 class="text-2xl font-bold text-slate-900">Statutory Rules &amp; Minimum Wages</h1>
    <p class="text-sm text-slate-500">Active Zambia PAYE, NAPSA, NHIMA, SDL rates, statutory wage floors (ECA No. 3 of 2019), and your JIC / CBA overrides.</p>
</div>

<div class="space-y-6">
    @if($activeRule)
        @include('statutory._summary', ['rule' => $activeRule])
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="bg-white rounded-xl border border-slate-200 p-6">
            <div class="mb-4">
                <h2 class="text-base font-bold text-slate-900">Minimum Wage Floors (ECA No. 3 of 2019)</h2>
                <p class="text-xs text-slate-500">
                    SI 48/2023 (General, <strong>{{ number_format($activeRule?->standard_monthly_hours ?: 208, 0) }} hrs/mo</strong>),
                    SI 50/2023 (Shop, <strong>{{ number_format($activeRule?->shop_standard_monthly_hours ?: 195, 0) }} hrs/mo</strong>),
                    Domestic &amp; SI 3/2025 (Transport). Night shift differential:
                    <strong>+{{ number_format(($activeRule?->night_shift_multiplier ?? 0.15) * 100, 0) }}%</strong> (18:00–06:00).
                </p>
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
                        @foreach($wageSchedules as $sectorKey => $grades)
                            <tr class="bg-sky-50/60">
                                <td colspan="3" class="px-3 py-1.5 font-bold text-navy-900 text-[11px] uppercase tracking-wide">
                                    {{ \App\Support\StatutoryWageSchedule::SECTORS[$sectorKey] ?? ucfirst($sectorKey) }}
                                </td>
                            </tr>
                            @foreach($grades as $gradeKey => $row)
                                <tr>
                                    <td class="px-3 py-1.5 text-slate-700">
                                        {{ $row['label'] ?? $gradeKey }}
                                        @if(! empty($row['note']))
                                            <span class="block text-[10px] text-slate-400">{{ $row['note'] }}</span>
                                        @endif
                                    </td>
                                    <td class="px-3 py-1.5 text-right tabular-nums font-semibold text-slate-900">{{ number_format((float) ($row['monthly'] ?? 0), 2) }}</td>
                                    <td class="px-3 py-1.5 text-right tabular-nums text-slate-600">{{ isset($row['hourly']) && $row['hourly'] !== null ? number_format((float) $row['hourly'], 2) : '—' }}</td>
                                </tr>
                            @endforeach
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 p-6">
            <div class="mb-4">
                <h2 class="text-base font-bold text-slate-900">JIC / CBA Wage Scale Overrides</h2>
                <p class="text-xs text-slate-500">
                    For sectors governed by Joint Industrial Councils (mining, construction, agriculture, hospitality, banking).
                    An active CBA grade overrides the default statutory order minimum floor.
                </p>
            </div>

            @can('manage-settings')
            <form method="POST" action="{{ route('settings.cba-scales.store') }}" class="grid grid-cols-1 sm:grid-cols-6 gap-2.5 p-3.5 rounded-xl bg-slate-50 border border-slate-200 mb-4 text-xs">
                @csrf
                <div class="sm:col-span-3">
                    <label class="block font-semibold text-slate-700 mb-1">CBA / JIC Name *</label>
                    <input name="cba_name" required placeholder="e.g. Mining JIC 2026" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5">
                </div>
                <div class="sm:col-span-3">
                    <label class="block font-semibold text-slate-700 mb-1">Sector</label>
                    <input name="sector_name" placeholder="e.g. Mining, Construction" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5">
                </div>
                <div class="sm:col-span-2">
                    <label class="block font-semibold text-slate-700 mb-1">Grade Code *</label>
                    <input name="grade_code" required placeholder="e.g. grade_3" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5">
                </div>
                <div class="sm:col-span-4">
                    <label class="block font-semibold text-slate-700 mb-1">Grade Label *</label>
                    <input name="grade_label" required placeholder="e.g. Operator Level 3" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5">
                </div>
                <div class="sm:col-span-2">
                    <label class="block font-semibold text-slate-700 mb-1">Min Monthly (K) *</label>
                    <input name="monthly_minimum" type="number" step="0.01" min="0" required placeholder="4500.00" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5">
                </div>
                <div class="sm:col-span-2">
                    <label class="block font-semibold text-slate-700 mb-1">Min Hourly (K)</label>
                    <input name="hourly_minimum" type="number" step="0.01" min="0" placeholder="Optional" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5">
                </div>
                <div class="sm:col-span-2 flex items-end">
                    <button type="submit" class="w-full px-3 py-1.5 rounded-lg bg-navy-900 hover:bg-navy-700 text-white font-semibold">+ Add CBA Grade</button>
                </div>
            </form>
            @endcan

            @if($cbaScales->isEmpty())
                <div class="rounded-lg border border-dashed border-slate-200 px-4 py-6 text-center text-xs text-slate-500">
                    No CBA overrides configured. Default statutory orders (SI 48/2023, SI 50/2023, SI 3/2025) apply to all non-exempt staff.
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-xs text-left">
                        <thead class="bg-slate-50 uppercase text-slate-500 border-b border-slate-200">
                            <tr>
                                <th class="px-2.5 py-2">CBA / Grade</th>
                                <th class="px-2.5 py-2 text-right">Monthly (K)</th>
                                <th class="px-2.5 py-2 text-right">Hourly (K)</th>
                                <th class="px-2.5 py-2 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($cbaScales as $scale)
                                <tr class="{{ $scale->is_active ? '' : 'opacity-50' }}">
                                    <td class="px-2.5 py-2">
                                        <span class="font-semibold text-slate-900 block">{{ $scale->grade_label }}</span>
                                        <span class="text-[10px] text-slate-500">{{ $scale->cba_name }} · <code>{{ $scale->grade_code }}</code></span>
                                    </td>
                                    <td class="px-2.5 py-2 text-right tabular-nums font-semibold">{{ number_format($scale->monthly_minimum, 2) }}</td>
                                    <td class="px-2.5 py-2 text-right tabular-nums text-slate-600">{{ $scale->hourly_minimum !== null ? number_format($scale->hourly_minimum, 2) : '—' }}</td>
                                    <td class="px-2.5 py-2 text-right whitespace-nowrap space-x-1">
                                        @can('manage-settings')
                                            <form method="POST" action="{{ route('settings.cba-scales.toggle', $scale) }}" class="inline">
                                                @csrf @method('PATCH')
                                                <button type="submit" class="px-2 py-0.5 rounded text-[10px] font-semibold {{ $scale->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">
                                                    {{ $scale->is_active ? 'Active' : 'Off' }}
                                                </button>
                                            </form>
                                            <form method="POST" action="{{ route('settings.cba-scales.destroy', $scale) }}" class="inline" onsubmit="return confirm('Remove this CBA wage scale?');">
                                                @csrf @method('DELETE')
                                                <button type="submit" class="px-2 py-0.5 rounded text-[10px] font-semibold bg-rose-50 text-rose-700 hover:bg-rose-100">Remove</button>
                                            </form>
                                        @endcan
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
