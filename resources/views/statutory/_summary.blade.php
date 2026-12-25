{{-- Read-only statutory rates for employers. Expects: $rule (StatutoryRuleVersion) --}}
@php
    $money = fn ($v) => 'K '.number_format((float) $v, 2);
    $pct = fn ($v) => rtrim(rtrim(number_format((float) $v * 100, 2), '0'), '.').'%';
    $bandCount = count($rule->paye_bands ?? []);
@endphp

<div class="bg-white rounded-xl border border-slate-200 overflow-hidden shadow-sm flex flex-col">
    {{-- Branded Top Accent Bar --}}
    <div class="h-1 bg-gradient-to-r from-navy-900 via-navy-700 to-accent"></div>

    {{-- Header --}}
    <div class="px-6 pt-5 pb-4 border-b border-slate-100 flex flex-wrap items-start justify-between gap-3">
        <div>
            <div class="flex items-center gap-2">
                <span class="inline-flex h-7 w-7 items-center justify-center rounded-lg bg-sky-50 text-navy-700 border border-sky-200/80 shrink-0">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                    </svg>
                </span>
                <h2 class="text-base font-bold text-slate-900">Statutory Rules</h2>
            </div>
            <p class="mt-1.5 text-xs font-medium text-navy-800">{{ $rule->name }}</p>
            <p class="text-[11px] text-slate-500">
                Effective {{ $rule->effective_from->format('d M Y') }}{{ $rule->effective_to ? ' – '.$rule->effective_to->format('d M Y') : ' onwards' }}
            </p>
        </div>

        <span class="inline-flex items-center gap-1 shrink-0 rounded-full border border-slate-200 bg-slate-50 px-2.5 py-1 text-[11px] font-semibold text-slate-600">
            <svg class="h-3 w-3 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
            </svg>
            Read-only
        </span>
    </div>

    <div class="p-6 space-y-5 flex-1">
        {{-- Social Security & Statutory Levies Strip --}}
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <div class="rounded-lg border border-slate-200 bg-slate-50/70 p-3.5">
                <div class="text-[10px] font-bold uppercase tracking-wider text-slate-500">NAPSA</div>
                <div class="mt-1 text-lg font-bold text-navy-900 tabular-nums">
                    {{ $pct($rule->napsa_employee_rate) }} <span class="text-xs font-semibold text-slate-400">+</span> {{ $pct($rule->napsa_employer_rate) }}
                </div>
                <div class="mt-0.5 text-[11px] text-slate-500 tabular-nums">Ceiling {{ $money($rule->napsa_insurable_ceiling) }}</div>
                <div class="text-[11px] text-slate-400 tabular-nums">Max {{ $money($rule->napsa_max_employee_contribution) }} / side</div>
            </div>

            <div class="rounded-lg border border-slate-200 bg-slate-50/70 p-3.5">
                <div class="text-[10px] font-bold uppercase tracking-wider text-slate-500">NHIMA</div>
                <div class="mt-1 text-lg font-bold text-navy-900 tabular-nums">
                    {{ $pct($rule->nhima_employee_rate) }} <span class="text-xs font-semibold text-slate-400">+</span> {{ $pct($rule->nhima_employer_rate) }}
                </div>
                <div class="mt-0.5 text-[11px] text-slate-500">On {{ $rule->nhima_base === 'gross' ? 'gross pay' : 'basic pay' }}</div>
                <div class="text-[11px] text-slate-400">No earnings cap</div>
            </div>

            <div class="rounded-lg border border-slate-200 bg-slate-50/70 p-3.5">
                <div class="text-[10px] font-bold uppercase tracking-wider text-slate-500">SDL (Employer)</div>
                <div class="mt-1 text-lg font-bold text-navy-900 tabular-nums">{{ $pct($rule->sdl_rate) }}</div>
                <div class="mt-0.5 text-[11px] text-slate-500">On total emoluments</div>
                <div class="text-[11px] text-slate-400">When applicable</div>
            </div>
        </div>

        {{-- Progressive PAYE Monthly Bands --}}
        <div>
            <div class="flex items-center justify-between mb-2">
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500">ZRA PAYE Monthly Bands</h3>
                <span class="text-[11px] text-slate-400">{{ $bandCount }} {{ Str::plural('band', $bandCount) }}</span>
            </div>
            <div class="rounded-lg border border-slate-200 overflow-hidden">
                <table class="w-full text-sm tabular-nums">
                    <thead class="bg-slate-50 border-b border-slate-200 text-[11px] uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-3.5 py-2 text-left font-semibold">Monthly Taxable Income</th>
                            <th class="px-3.5 py-2 text-right font-semibold">Rate</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($rule->paye_bands ?? [] as $band)
                            @php
                                $rateVal = (float) ($band['rate'] ?? 0);
                                $badgeClass = match (true) {
                                    $rateVal <= 0 => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                    $rateVal <= 0.20 => 'bg-sky-50 text-sky-700 border-sky-200',
                                    $rateVal <= 0.30 => 'bg-amber-50 text-amber-700 border-amber-200',
                                    default => 'bg-navy-900 text-white border-navy-900',
                                };
                            @endphp
                            <tr class="hover:bg-slate-50/80 transition">
                                <td class="px-3.5 py-2.5 text-slate-700">
                                    {{ $band['max'] === null ? 'Above '.$money($band['min']) : $money($band['min']).' – '.$money($band['max']) }}
                                </td>
                                <td class="px-3.5 py-2.5 text-right">
                                    <span class="inline-block rounded-md border px-2 py-0.5 text-xs font-bold {{ $badgeClass }}">
                                        {{ $pct($rateVal) }}
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Minimum Wages by Category --}}
        @if(! empty($rule->minimum_wages))
            <div>
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-2">Statutory Minimum Wages (Monthly)</h3>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                    @foreach($rule->minimum_wages as $cat => $amt)
                        <div class="flex items-center justify-between gap-2 rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs">
                            <span class="font-medium text-slate-600">{{ ucfirst($cat) }}</span>
                            <span class="font-bold text-slate-900 tabular-nums">{{ $money($amt) }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- Overtime & Leave Defaults --}}
        <div class="grid grid-cols-3 gap-2 pt-1">
            <div class="rounded-lg bg-sky-50/70 border border-sky-100 px-3 py-2 text-center">
                <div class="text-[10px] font-semibold uppercase tracking-wide text-slate-500">OT Normal</div>
                <div class="text-sm font-bold text-navy-900 tabular-nums">{{ rtrim(rtrim(number_format((float) $rule->overtime_normal_multiplier, 2), '0'), '.') }}x</div>
            </div>
            <div class="rounded-lg bg-sky-50/70 border border-sky-100 px-3 py-2 text-center">
                <div class="text-[10px] font-semibold uppercase tracking-wide text-slate-500">OT Holiday</div>
                <div class="text-sm font-bold text-navy-900 tabular-nums">{{ rtrim(rtrim(number_format((float) $rule->overtime_holiday_multiplier, 2), '0'), '.') }}x</div>
            </div>
            <div class="rounded-lg bg-sky-50/70 border border-sky-100 px-3 py-2 text-center">
                <div class="text-[10px] font-semibold uppercase tracking-wide text-slate-500">Leave / Mo</div>
                <div class="text-sm font-bold text-navy-900 tabular-nums">{{ rtrim(rtrim(number_format((float) $rule->annual_leave_days_per_month, 2), '0'), '.') }}d</div>
            </div>
        </div>
    </div>

    {{-- Footer Note --}}
    <div class="px-6 py-3.5 bg-slate-50 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2 text-xs text-slate-500">
        <span>Maintained by ZamSmart and applied automatically by pay date.</span>
        @if(Route::has('compliance'))
            <a href="{{ route('compliance') }}" target="_blank" class="font-semibold text-navy-700 hover:text-accent hover:underline shrink-0">
                Full compliance guide ↗
            </a>
        @endif
    </div>
</div>
