@php
    $layouts = config('payment_layouts');
    $c = $payouts['channels'];
    $t = $payouts['totals'];
    $bankLayouts = collect($layouts)->filter(fn ($l) => $l['channel'] === 'bank');
    $chosen = $run->company->payout_bank_layout ?? 'zanaco';
    $problemCount = count($payouts['problems'] ?? []);
    $totalDisbursed = (float) ($t['bank'] ?? 0) + (float) ($t['airtel'] ?? 0) + (float) ($t['mtn'] ?? 0) + (float) ($t['zamtel'] ?? 0) + (float) ($t['cash'] ?? 0);
@endphp
<section id="payouts" x-data="{ format: 'xlsx', bank: '{{ $chosen }}' }" class="bg-white rounded-xl border border-slate-200 p-5 mb-6 scroll-mt-24 space-y-4">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <div class="flex flex-wrap items-center gap-2">
                <h2 class="text-sm font-bold text-slate-900">Payment Files</h2>
                @if($problemCount === 0)
                    <span class="px-2 py-0.5 rounded-full bg-teal-50 border border-teal-200 text-teal-800 text-[11px] font-semibold">All ready</span>
                @else
                    <span class="px-2 py-0.5 rounded-full bg-rose-50 border border-rose-200 text-rose-800 text-[11px] font-semibold">{{ $problemCount }} {{ Str::plural('issue', $problemCount) }}</span>
                @endif
            </div>
            <p class="text-xs text-slate-500 mt-0.5">
                Total payout: <strong class="text-slate-800 tabular-nums">K {{ number_format($totalDisbursed, 2) }}</strong> · One file per channel, ready for bulk upload.
            </p>
        </div>
        <div class="inline-flex self-start sm:self-auto rounded-lg border border-slate-200 bg-slate-50 p-0.5 text-xs font-semibold" role="group" aria-label="File format">
            <button type="button" @click="format = 'xlsx'" :class="format === 'xlsx' ? 'bg-navy-900 text-white' : 'text-slate-600 hover:text-slate-900'" class="px-3 py-1 rounded-md transition-colors">Excel</button>
            <button type="button" @click="format = 'csv'" :class="format === 'csv' ? 'bg-navy-900 text-white' : 'text-slate-600 hover:text-slate-900'" class="px-3 py-1 rounded-md transition-colors">CSV</button>
        </div>
    </div>

    @error('payouts')<div class="rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700">{{ $message }}</div>@enderror

    @if($problemCount > 0)
        <div class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
            <strong>Fix {{ $problemCount }} {{ Str::plural('payment', $problemCount) }} before uploading</strong> — the bank or provider would reject {{ $problemCount === 1 ? 'it' : 'them' }}:
            <ul class="mt-1.5 space-y-1 text-xs">
                @foreach($payouts['problems'] as $p)
                    <li class="flex flex-wrap items-center justify-between gap-2">
                        <span><strong>{{ $p['item']->employee->full_name }}</strong>: {{ implode(' ', $p['problems']) }}</span>
                        <a href="{{ route('employees.edit', $p['item']->employee) }}" class="font-semibold underline whitespace-nowrap">Fix →</a>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-xl border border-slate-200 bg-slate-50/40 p-3.5 flex flex-col justify-between">
            <div>
                <div class="text-xs font-medium text-slate-500">Bank Transfer</div>
                <div class="text-sm font-bold text-slate-900 tabular-nums mt-0.5">{{ $c['bank'] }} {{ Str::plural('person', $c['bank']) }} · K {{ number_format($t['bank'], 2) }}</div>
            </div>
            @if($c['bank'])
                <div class="mt-3 space-y-2">
                    <select x-model="bank" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs" aria-label="Bank layout">
                        @foreach($bankLayouts as $key => $l)<option value="{{ $key }}">{{ $l['label'] }}</option>@endforeach
                    </select>
                    <a :href="'{{ route('payroll.payouts', [$run, '__L__']) }}'.replace('__L__', bank) + '?format=' + format" class="block text-center px-3 py-2 rounded-lg bg-navy-900 hover:bg-navy-800 text-white text-xs font-semibold">Download Bank File</a>
                </div>
            @endif
        </div>
        @foreach(['airtel' => 'airtel', 'mtn' => 'mtn'] as $channel => $layoutKey)
            <div class="rounded-xl border border-slate-200 bg-slate-50/40 p-3.5 flex flex-col justify-between">
                <div>
                    <div class="text-xs font-medium text-slate-500">{{ \App\Support\PaymentDetails::providerLabel($channel) }}</div>
                    <div class="text-sm font-bold text-slate-900 tabular-nums mt-0.5">{{ $c[$channel] }} {{ Str::plural('person', $c[$channel]) }} · K {{ number_format($t[$channel], 2) }}</div>
                </div>
                @if($c[$channel])
                    <a :href="'{{ route('payroll.payouts', [$run, $layoutKey]) }}?format=' + format" class="mt-3 block text-center px-3 py-2 rounded-lg bg-navy-900 hover:bg-navy-800 text-white text-xs font-semibold">Download {{ $layouts[$layoutKey]['label'] }}</a>
                @endif
            </div>
        @endforeach
        <div class="rounded-xl border border-slate-200 bg-slate-50/40 p-3.5 flex flex-col justify-between">
            <div>
                <div class="text-xs font-medium text-slate-500">Other Channels</div>
                <div class="text-xs text-slate-700 mt-1 space-y-0.5 tabular-nums">
                    @if($c['zamtel'])<span class="block">Zamtel Kwacha: <strong>{{ $c['zamtel'] }}</strong> · K {{ number_format($t['zamtel'], 2) }}</span>@endif
                    @if($c['other_mobile'])<span class="block text-rose-700 font-semibold">Unknown provider: {{ $c['other_mobile'] }}</span>@endif
                    <span class="block">Cash: <strong>{{ $c['cash'] }}</strong> · K {{ number_format($t['cash'], 2) }}</span>
                </div>
            </div>
            <div class="mt-3 space-y-1.5">
                @if($c['zamtel'] && isset($layouts['zamtel']))
                    <a :href="'{{ route('payroll.payouts', [$run, 'zamtel']) }}?format=' + format" class="block text-center px-3 py-1.5 rounded-lg bg-navy-900 hover:bg-navy-800 text-white text-xs font-semibold">Download Zamtel File</a>
                @endif
                <a :href="'{{ route('payroll.payouts', [$run, 'generic']) }}?format=' + format" class="block text-center px-3 py-2 rounded-lg border border-slate-300 bg-white text-slate-700 text-xs font-semibold hover:bg-slate-50">Everyone (Standard List)</a>
            </div>
        </div>
    </div>
</section>
