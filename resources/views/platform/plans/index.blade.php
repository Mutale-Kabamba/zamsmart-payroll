@extends('layouts.platform')

@section('title', 'Plans, Pricing & Feature Matrix')

@section('content')
<div class="max-w-6xl mx-auto space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-2xl font-semibold text-slate-900">Plans, Pricing &amp; Feature Matrix</h1>
            <p class="text-sm text-slate-600 mt-1">Updates saved here immediately sync to the public <strong>/pricing</strong> page, invoice billing, and Growth Hub MRR.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('pricing') }}" target="_blank" class="px-3.5 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-800">Preview /pricing →</a>
            <form method="POST" action="{{ route('platform.plans.reset') }}" onsubmit="return confirm('Reset all plan prices and the Feature Matrix back to defaults?')">
                @csrf
                <button type="submit" class="px-3.5 py-2 rounded-lg border border-rose-200 bg-white hover:bg-rose-50 text-xs font-semibold text-rose-700">Reset Defaults</button>
            </form>
        </div>
    </div>

    {{-- Pricing Plans Editor --}}
    <form method="POST" action="{{ route('platform.plans.update') }}" class="bg-white rounded-xl border border-slate-200 p-5 space-y-5">
        @csrf
        @method('PUT')

        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <h2 class="text-base font-semibold text-slate-900">Pricing Tiers (ZMW)</h2>
            <button type="submit" class="px-4 py-2 rounded-lg bg-navy-900 hover:bg-navy-800 text-white text-xs font-semibold">Save Pricing</button>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
            @foreach($plans as $slug => $plan)
                <div class="rounded-xl border border-slate-200 bg-slate-50/50 p-4 space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-bold uppercase tracking-wider text-slate-500">{{ $slug }}</span>
                        <label class="inline-flex items-center gap-1.5 text-xs font-medium text-slate-700 cursor-pointer">
                            <input type="hidden" name="plans[{{ $slug }}][popular]" value="0">
                            <input type="checkbox" name="plans[{{ $slug }}][popular]" value="1" @checked(! empty($plan['popular'])) class="rounded border-slate-300 text-teal-600">
                            Most Popular badge
                        </label>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-600 mb-1">Display Name</label>
                            <input type="text" name="plans[{{ $slug }}][name]" value="{{ $plan['name'] ?? '' }}" required class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-sm">
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-600 mb-1">Support Label</label>
                            <input type="text" name="plans[{{ $slug }}][support]" value="{{ $plan['support'] ?? '' }}" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-sm">
                        </div>
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">Tagline</label>
                        <input type="text" name="plans[{{ $slug }}][tagline]" value="{{ $plan['tagline'] ?? '' }}" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-sm">
                    </div>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-600 mb-1">Monthly (K)</label>
                            <input type="number" step="0.01" min="0" name="plans[{{ $slug }}][monthly_price]" value="{{ $plan['monthly_price'] ?? '' }}" placeholder="Custom" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-sm tabular-nums">
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-600 mb-1">Annual (K)</label>
                            <input type="number" step="0.01" min="0" name="plans[{{ $slug }}][annual_price]" value="{{ $plan['annual_price'] ?? '' }}" placeholder="Auto 10×" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-sm tabular-nums">
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-600 mb-1">Included Staff</label>
                            <input type="number" min="0" name="plans[{{ $slug }}][included_staff]" value="{{ $plan['included_staff'] ?? '' }}" placeholder="Custom" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-sm tabular-nums">
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-600 mb-1">Extra / Staff</label>
                            <input type="number" step="0.01" min="0" name="plans[{{ $slug }}][extra_staff_rate]" value="{{ $plan['extra_staff_rate'] ?? '' }}" placeholder="0" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-sm tabular-nums">
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </form>

    {{-- Feature Matrix Editor --}}
    <form method="POST" action="{{ route('platform.plans.matrix') }}" class="bg-white rounded-xl border border-slate-200 p-5 space-y-5">
        @csrf
        @method('PUT')

        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <div>
                <h2 class="text-base font-semibold text-slate-900">Public Feature Matrix</h2>
                <p class="text-xs text-slate-500 mt-0.5">Edit any row label, status (`Live` / `Planned` / `Beta`), and tier cells (`Yes`, `—`, or custom text).</p>
            </div>
            <button type="submit" class="px-4 py-2 rounded-lg bg-navy-900 hover:bg-navy-800 text-white text-xs font-semibold shrink-0">Save Matrix</button>
        </div>

        <div class="overflow-x-auto border border-slate-200 rounded-xl">
            <table class="min-w-full text-xs">
                <thead class="bg-slate-50 border-b border-slate-200">
                    <tr>
                        <th class="px-3 py-2.5 text-left font-semibold text-slate-600 min-w-[260px]">Feature</th>
                        <th class="px-2 py-2.5 text-left font-semibold text-slate-600 w-24">Status</th>
                        <th class="px-2 py-2.5 text-left font-semibold text-slate-600 w-28">Starter</th>
                        <th class="px-2 py-2.5 text-left font-semibold text-slate-600 w-28">Growth</th>
                        <th class="px-2 py-2.5 text-left font-semibold text-slate-600 w-28">Enterprise</th>
                        <th class="px-2 py-2.5 text-left font-semibold text-slate-600 w-28">Custom</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($matrix as $group => $rows)
                        <tr class="bg-slate-50/70">
                            <td colspan="6" class="px-3 py-2 font-bold uppercase tracking-wider text-[10px] text-slate-600">{{ $group }}</td>
                        </tr>
                        @foreach($rows as $i => $row)
                            <tr>
                                <td class="px-2 py-1.5">
                                    <input type="text" name="matrix[{{ $group }}][{{ $i }}][label]" value="{{ $row['label'] ?? '' }}" class="w-full rounded border border-slate-200 px-2 py-1 text-xs">
                                </td>
                                <td class="px-2 py-1.5">
                                    <select name="matrix[{{ $group }}][{{ $i }}][status]" class="w-full rounded border border-slate-200 bg-white px-1.5 py-1 text-xs">
                                        @foreach(['Live', 'Planned', 'Beta'] as $st)
                                            <option value="{{ $st }}" @selected(($row['status'] ?? 'Live') === $st)>{{ $st }}</option>
                                        @endforeach
                                    </select>
                                </td>
                                @for($t = 0; $t < 4; $t++)
                                    <td class="px-2 py-1.5">
                                        <input type="text" name="matrix[{{ $group }}][{{ $i }}][tiers][{{ $t }}]" value="{{ $row['tiers'][$t] ?? '—' }}" class="w-full rounded border border-slate-200 px-2 py-1 text-xs">
                                    </td>
                                @endfor
                            </tr>
                        @endforeach
                    @endforeach
                </tbody>
            </table>
        </div>
    </form>
</div>
@endsection
