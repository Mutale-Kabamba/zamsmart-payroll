{{-- Read-only statutory rates for employers. Expects: $rule (StatutoryRuleVersion) --}}
@php
    $money = fn ($v) => 'K '.number_format((float) $v, 2);
    $pct = fn ($v) => rtrim(rtrim(number_format((float) $v * 100, 2), '0'), '.').'%';
@endphp
<div class="bg-white rounded-xl border border-slate-200 p-6">
    <div class="flex items-start justify-between gap-3">
        <div>
            <h2 class="text-base font-bold text-slate-900">Statutory Rules</h2>
            <p class="text-xs text-slate-500">{{ $rule->name }} · effective {{ $rule->effective_from->format('d M Y') }}{{ $rule->effective_to ? ' – '.$rule->effective_to->format('d M Y') : '' }}</p>
        </div>
        <span class="shrink-0 rounded-full border border-slate-200 bg-slate-50 px-2.5 py-0.5 text-xs font-semibold text-slate-600">Read-only</span>
    </div>
    <p class="mt-2 text-xs text-slate-500">National rates are maintained by ZamSmart for all employers and applied automatically by pay date.</p>

    <div class="mt-4 grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
        <div>
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500 mb-1">PAYE bands (monthly)</p>
            <table class="w-full tabular-nums">
                @foreach($rule->paye_bands ?? [] as $band)
                    <tr class="border-b border-slate-100">
                        <td class="py-1 text-slate-600">{{ $band['max'] === null ? 'Above '.$money($band['min']) : $money($band['min']).' – '.$money($band['max']) }}</td>
                        <td class="py-1 text-right font-semibold">{{ $pct($band['rate']) }}</td>
                    </tr>
                @endforeach
            </table>
        </div>
        <div class="space-y-3">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">NAPSA</p>
                <p class="font-semibold">{{ $pct($rule->napsa_employee_rate) }} + {{ $pct($rule->napsa_employer_rate) }} <span class="font-normal text-slate-500">· ceiling {{ $money($rule->napsa_insurable_ceiling) }}</span></p>
            </div>
            <div>
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">NHIMA</p>
                <p class="font-semibold">{{ $pct($rule->nhima_employee_rate) }} + {{ $pct($rule->nhima_employer_rate) }} <span class="font-normal text-slate-500">· on basic pay</span></p>
            </div>
            <div>
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Minimum wages</p>
                <p class="text-slate-600">
                    @foreach($rule->minimum_wages ?? [] as $cat => $amt)
                        {{ ucfirst($cat) }} {{ $money($amt) }}@if(! $loop->last) · @endif
                    @endforeach
                </p>
            </div>
        </div>
    </div>
</div>
