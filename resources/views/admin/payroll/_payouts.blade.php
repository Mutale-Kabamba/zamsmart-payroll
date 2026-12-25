@php
    $layouts = config('payment_layouts');
    $c = $payouts['channels'];
    $t = $payouts['totals'];
    $bankLayouts = collect($layouts)->filter(fn ($l) => $l['channel'] === 'bank');
    $chosen = $run->company->payout_bank_layout ?? 'zanaco';
@endphp
<section id="payouts" x-data="{ format: 'xlsx', bank: '{{ $chosen }}' }" class="bg-white rounded-xl border border-slate-200 p-4 mb-6 scroll-mt-24">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-3">
        <div class="text-sm font-semibold text-slate-800 text-center sm:text-left">Payment files
            <span class="block text-xs font-normal text-slate-500">One file per channel, ready for your bank's or provider's bulk upload. Layouts are starting points: confirm the column order with your bank before the first live upload.</span>
        </div>
        <div class="flex justify-center gap-1 text-xs font-semibold" role="group" aria-label="File format">
            <button type="button" @click="format = 'xlsx'" :class="format === 'xlsx' ? 'bg-navy text-white' : 'bg-slate-100 text-slate-600'" class="px-2.5 py-1 rounded-full">Excel</button>
            <button type="button" @click="format = 'csv'" :class="format === 'csv' ? 'bg-navy text-white' : 'bg-slate-100 text-slate-600'" class="px-2.5 py-1 rounded-full">CSV</button>
        </div>
    </div>

    @error('payouts')<div class="mb-3 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700">{{ $message }}</div>@enderror

    @if($payouts['problems'])
        <div class="mb-3 rounded-lg border border-rose-200 bg-rose-50 px-3 py-2.5 text-sm text-rose-800">
            <strong>Fix {{ count($payouts['problems']) }} {{ Str::plural('payment', count($payouts['problems'])) }} before uploading</strong> — the bank or provider would reject {{ count($payouts['problems']) === 1 ? 'it' : 'them' }}:
            <ul class="mt-1 space-y-0.5 text-xs">
                @foreach($payouts['problems'] as $p)
                    <li><a href="{{ route('employees.edit', $p['item']->employee) }}" class="font-semibold underline">{{ $p['item']->employee->full_name }}</a>: {{ implode(' ', $p['problems']) }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-lg border border-slate-200 p-3">
            <div class="text-xs font-semibold text-slate-500">Bank transfer</div>
            <div class="text-sm font-bold text-slate-900">{{ $c['bank'] }} {{ Str::plural('person', $c['bank']) }} · K {{ number_format($t['bank'], 2) }}</div>
            @if($c['bank'])
                <select x-model="bank" class="mt-2 w-full rounded-lg border border-slate-300 px-2 py-1.5 text-xs" aria-label="Bank layout">
                    @foreach($bankLayouts as $key => $l)<option value="{{ $key }}">{{ $l['label'] }}</option>@endforeach
                </select>
                <a :href="'{{ route('payroll.payouts', [$run, '__L__']) }}'.replace('__L__', bank) + '?format=' + format" class="mt-2 block text-center px-3 py-1.5 rounded-lg bg-navy hover:bg-navy-800 text-white text-xs font-semibold">Download bank file</a>
            @endif
        </div>
        @foreach(['airtel' => 'airtel', 'mtn' => 'mtn'] as $channel => $layoutKey)
            <div class="rounded-lg border border-slate-200 p-3">
                <div class="text-xs font-semibold text-slate-500">{{ \App\Support\PaymentDetails::providerLabel($channel) }}</div>
                <div class="text-sm font-bold text-slate-900">{{ $c[$channel] }} {{ Str::plural('person', $c[$channel]) }} · K {{ number_format($t[$channel], 2) }}</div>
                @if($c[$channel])
                    <a :href="'{{ route('payroll.payouts', [$run, $layoutKey]) }}?format=' + format" class="mt-2 block text-center px-3 py-1.5 rounded-lg bg-navy hover:bg-navy-800 text-white text-xs font-semibold">Download {{ $layouts[$layoutKey]['label'] }}</a>
                @endif
            </div>
        @endforeach
        <div class="rounded-lg border border-slate-200 p-3">
            <div class="text-xs font-semibold text-slate-500">Other</div>
            <div class="text-sm text-slate-700">
                @if($c['zamtel'])<span class="block">Zamtel Kwacha: {{ $c['zamtel'] }} · K {{ number_format($t['zamtel'], 2) }}</span>@endif
                @if($c['other_mobile'])<span class="block text-rose-700">Unknown provider: {{ $c['other_mobile'] }}</span>@endif
                <span class="block">Cash: {{ $c['cash'] }} · K {{ number_format($t['cash'], 2) }}</span>
            </div>
            <a :href="'{{ route('payroll.payouts', [$run, 'generic']) }}?format=' + format" class="mt-2 block text-center px-3 py-1.5 rounded-lg border border-slate-300 text-slate-700 text-xs font-semibold hover:bg-slate-50">Everyone (standard list)</a>
        </div>
    </div>
</section>
