@extends('layouts.app')
@section('title', 'Contractors — ZamSmart Payroll')

@section('content')
<div class="mb-6 flex flex-col sm:flex-row sm:items-end sm:justify-between gap-3">
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-slate-900">Contractors &amp; withholding tax</h1>
        <p class="text-sm text-slate-500">For consultants and suppliers of services who are not employees: withholding tax (WHT) is taken off the invoice and paid to ZRA. No PAYE, NAPSA or NHIMA.</p>
    </div>
    <form method="GET" class="flex items-center gap-2 justify-center">
        <input type="month" name="period" value="{{ $period }}" onchange="this.form.submit()" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm" aria-label="Month">
    </form>
</div>

@error('payment')<div class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ $message }}</div>@enderror

<div class="grid gap-3 sm:grid-cols-3 mb-6">
    <div class="rounded-xl border border-slate-200 bg-white p-4 text-center sm:text-left">
        <div class="text-xs font-semibold uppercase tracking-wider text-slate-400">Invoices {{ \Carbon\Carbon::createFromFormat('Y-m', $period)->format('M Y') }}</div>
        <div class="text-2xl font-bold text-navy">K {{ number_format($totals['gross'], 2) }}</div>
    </div>
    <div class="rounded-xl border border-slate-200 bg-white p-4 text-center sm:text-left">
        <div class="text-xs font-semibold uppercase tracking-wider text-slate-400">WHT due to ZRA</div>
        <div class="text-2xl font-bold text-rose-700">K {{ number_format($totals['wht'], 2) }}</div>
        <div class="text-[11px] text-slate-500">Due by the 14th of the following month</div>
    </div>
    <div class="rounded-xl border border-slate-200 bg-white p-4 text-center sm:text-left">
        <div class="text-xs font-semibold uppercase tracking-wider text-slate-400">Paid to contractors</div>
        <div class="text-2xl font-bold text-teal-700">K {{ number_format($totals['net'], 2) }}</div>
    </div>
</div>

<div class="grid gap-6 lg:grid-cols-3">
    <div class="lg:col-span-2 space-y-6">
        {{-- Payments this month --}}
        <div class="bg-white rounded-xl border border-slate-200">
            <div class="px-4 py-3 border-b border-slate-100 flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-sm font-bold text-slate-900">Payments</h2>
                @can('export-payroll')
                    <div class="flex flex-wrap gap-1 text-xs font-semibold" x-data="{ format: 'xlsx' }">
                        <select x-model="format" class="rounded border border-slate-300 px-2 py-1" aria-label="Format"><option value="xlsx">Excel</option><option value="csv">CSV</option></select>
                        <a :href="'{{ route('contractors.export', 'wht') }}?period={{ $period }}&format=' + format" class="px-2.5 py-1 rounded bg-navy text-white">WHT schedule</a>
                        <a :href="'{{ route('contractors.export', 'bank') }}?period={{ $period }}&format=' + format" class="px-2.5 py-1 rounded border border-slate-300 text-slate-700">Bank file</a>
                    </div>
                @endcan
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                        <tr><th class="px-4 py-2">Contractor</th><th class="px-4 py-2">Invoice</th><th class="px-4 py-2 text-right">Gross</th><th class="px-4 py-2 text-right">WHT</th><th class="px-4 py-2 text-right">Net</th><th class="px-4 py-2">Status</th><th class="px-4 py-2"></th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($payments as $payment)
                            <tr>
                                <td class="px-4 py-2.5"><div class="font-semibold text-slate-900">{{ $payment->contractor->name }}</div><div class="text-xs text-slate-500">{{ $payment->payment_date->format('d M Y') }}{{ $payment->description ? ' • '.$payment->description : '' }}</div></td>
                                <td class="px-4 py-2.5 text-xs">{{ $payment->invoice_no ?: '—' }}</td>
                                <td class="px-4 py-2.5 text-right tabular-nums">{{ number_format($payment->gross, 2) }}</td>
                                <td class="px-4 py-2.5 text-right tabular-nums text-rose-700">{{ number_format($payment->wht_amount, 2) }}<div class="text-[11px] text-slate-400">{{ rtrim(rtrim(number_format($payment->wht_rate * 100, 2), '0'), '.') }}%</div></td>
                                <td class="px-4 py-2.5 text-right tabular-nums font-semibold">{{ number_format($payment->net, 2) }}</td>
                                <td class="px-4 py-2.5"><span class="px-2 py-0.5 rounded-full text-xs font-semibold {{ ['pending' => 'bg-amber-100 text-amber-800', 'approved' => 'bg-teal-100 text-teal-700', 'paid' => 'bg-emerald-100 text-emerald-700', 'rejected' => 'bg-rose-100 text-rose-700'][$payment->status] }}">{{ \App\Models\ContractorPayment::STATUSES[$payment->status] }}</span></td>
                                <td class="px-4 py-2.5 text-right whitespace-nowrap text-xs font-semibold">
                                    @if($payment->status === 'pending')
                                        @php $chain = app(\App\Services\ApprovalService::class)->pendingFor($payment); @endphp
                                        @if($chain && app(\App\Services\ApprovalService::class)->canAct(auth()->user(), $chain))
                                            <form method="POST" action="{{ route('contractors.payments.decide', $payment) }}" class="inline">@csrf<input type="hidden" name="action" value="approve"><button class="text-teal-700 hover:underline">{{ $chain->current_step < $chain->stepCount() ? 'Approve & send on' : 'Approve' }}</button></form>
                                            <form method="POST" action="{{ route('contractors.payments.decide', $payment) }}" class="inline ml-2">@csrf<input type="hidden" name="action" value="reject"><button class="text-slate-500 hover:underline">Decline</button></form>
                                        @else
                                            @include('partials.approval-waiting', ['chain' => $chain])
                                        @endif
                                    @elseif($payment->status === 'approved')
                                        @can('approve-payroll')
                                            <form method="POST" action="{{ route('contractors.payments.decide', $payment) }}" class="inline">@csrf<input type="hidden" name="action" value="paid"><button class="text-emerald-700 hover:underline">Mark paid</button></form>
                                        @endcan
                                    @endif
                                    @if($payment->isLocked())
                                        <a href="{{ route('contractors.payments.wht-certificate', $payment) }}" class="text-sky-700 hover:underline ml-2">WHT PDF</a>
                                        <form method="POST" action="{{ route('contractors.payments.wht-whatsapp', $payment) }}" class="inline ml-2">@csrf<button class="text-emerald-700 hover:underline">WhatsApp WHT</button></form>
                                    @endif
                                    @unless($payment->isLocked())
                                        <form method="POST" action="{{ route('contractors.payments.destroy', $payment) }}" class="inline ml-2" data-confirm="Delete this payment?">@csrf @method('DELETE')<button class="text-red-600 hover:underline">Delete</button></form>
                                    @endunless
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7"><x-ui.empty-state icon="payroll" title="No contractor payments this month." compact>Record a consultant or supplier invoice and the withholding tax due to ZRA is worked out for you.</x-ui.empty-state></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Contractors --}}
        <div class="bg-white rounded-xl border border-slate-200">
            <h2 class="px-4 py-3 border-b border-slate-100 text-sm font-bold text-slate-900">Contractors</h2>
            <div class="divide-y divide-slate-100">
                @forelse($contractors as $contractor)
                    <div class="px-4 py-2.5 flex items-center justify-between gap-3 text-sm {{ $contractor->is_active ? '' : 'opacity-50' }}">
                        <div>
                            <div class="font-semibold text-slate-900 flex items-center gap-2">
                                <span>{{ $contractor->name }}</span>
                                <span class="text-[10px] font-semibold px-1.5 py-0.5 rounded bg-slate-100 text-slate-600">{{ \App\Models\Contractor::ENGAGEMENT_TYPES[$contractor->engagement_type ?? 'individual_consultant'] ?? 'Consultant' }}</span>
                                @if($contractor->hasMisclassificationRisk())
                                    <span class="text-[10px] font-semibold px-1.5 py-0.5 rounded bg-amber-50 text-amber-700">Check TPIN</span>
                                @endif
                                @if($contractor->isExpiringSoon())
                                    <span class="text-[10px] font-semibold px-1.5 py-0.5 rounded bg-rose-50 text-rose-700">Ending soon</span>
                                @endif
                            </div>
                            <div class="text-xs text-slate-500">
                                {{ $contractor->service ?: 'Services' }} • TPIN {{ $contractor->tpin ?: 'missing' }} •
                                WHT {{ rtrim(rtrim(number_format($contractor->effectiveWhtRate($rules) * 100, 2), '0'), '.') }}%{{ $contractor->wht_rate !== null ? ' (own rate)' : '' }}
                                {{ $contractor->is_resident ? '' : '• non-resident' }}
                            </div>
                        </div>
                        <a href="{{ route('contractors.index', ['period' => $period, 'edit' => $contractor->id]) }}" class="text-xs font-semibold text-teal-700 hover:underline">Edit</a>
                    </div>
                @empty
                    <div class="px-4 py-8 text-center text-sm text-slate-500">Add a contractor to record their invoices.</div>
                @endforelse
            </div>
        </div>
    </div>

    <div class="space-y-6">
        {{-- New payment --}}
        @if($contractors->where('is_active', true)->isNotEmpty())
            <form method="POST" action="{{ route('contractors.payments.store') }}" x-data="{ gross: 0, rate: 0, rates: @js($contractors->mapWithKeys(fn ($c) => [$c->id => $c->effectiveWhtRate($rules)])) }" class="bg-white rounded-xl border border-slate-200 p-5 space-y-3">
                @csrf
                <h2 class="text-base font-bold text-slate-900">Record an invoice</h2>
                <select name="contractor_id" required @change="rate = rates[$event.target.value] || 0" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" aria-label="Contractor">
                    <option value="">Contractor…</option>
                    @foreach($contractors->where('is_active', true) as $contractor)<option value="{{ $contractor->id }}">{{ $contractor->name }}</option>@endforeach
                </select>
                <div class="grid grid-cols-2 gap-2">
                    <input type="number" name="gross" step="0.01" min="0.01" required x-model.number="gross" placeholder="Invoice amount (K)" class="rounded-lg border border-slate-300 px-3 py-2 text-sm" aria-label="Invoice amount">
                    <input type="date" name="payment_date" value="{{ now()->toDateString() }}" required class="rounded-lg border border-slate-300 px-3 py-2 text-sm" aria-label="Payment date">
                </div>
                <input name="invoice_no" placeholder="Invoice number" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <input name="description" placeholder="What it was for" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <p class="text-xs text-slate-600" x-show="gross > 0 && rate > 0">
                    WHT <strong class="text-rose-700" x-text="'K ' + (gross * rate).toFixed(2)"></strong> •
                    pay <strong class="text-teal-700" x-text="'K ' + (gross - gross * rate).toFixed(2)"></strong>
                </p>
                <button class="w-full px-4 py-2.5 rounded-lg bg-teal-600 hover:bg-teal-700 text-white text-sm font-semibold">Save payment</button>
            </form>
        @endif

        {{-- Add / edit contractor --}}
        @php $c = $editing ?? new \App\Models\Contractor(['is_resident' => true, 'payment_method' => 'bank', 'is_active' => true]); @endphp
        <form method="POST" action="{{ $editing ? route('contractors.update', $editing) : route('contractors.store') }}" class="bg-white rounded-xl border border-slate-200 p-5 space-y-3">
            @csrf
            @if($editing) @method('PUT') @endif
            <h2 class="text-base font-bold text-slate-900">{{ $editing ? 'Edit '.$editing->name : 'Add a contractor' }}</h2>
            <input name="name" value="{{ old('name', $c->name) }}" required placeholder="Name or business name" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <div class="grid grid-cols-2 gap-2">
                <select name="engagement_type" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm" aria-label="Engagement type">
                    @foreach(\App\Models\Contractor::ENGAGEMENT_TYPES as $ek => $ev)
                        <option value="{{ $ek }}" @selected(old('engagement_type', $c->engagement_type ?? 'individual_consultant') === $ek)>{{ $ev }}</option>
                    @endforeach
                </select>
                <input name="contract_end_date" type="date" value="{{ old('contract_end_date', $c->contract_end_date?->toDateString()) }}" title="Contract end date (optional)" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div class="grid grid-cols-2 gap-2">
                <input name="tpin" value="{{ old('tpin', $c->tpin) }}" placeholder="TPIN" inputmode="numeric" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <input name="nrc_number" value="{{ old('nrc_number', $c->nrc_number) }}" placeholder="NRC (individuals)" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            @error('tpin')<p class="text-xs text-red-600">{{ $message }}</p>@enderror
            <input name="service" value="{{ old('service', $c->service) }}" placeholder="Service, e.g. IT support" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <div class="grid grid-cols-2 gap-2">
                <input name="email" type="email" value="{{ old('email', $c->email) }}" placeholder="Email" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <input name="whatsapp_phone" value="{{ old('whatsapp_phone', $c->whatsapp_phone ?? $c->phone) }}" placeholder="WhatsApp / Phone" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div class="rounded-lg border border-slate-200 bg-slate-50 p-2.5 space-y-1.5 text-[11px] text-slate-700">
                <div class="font-semibold text-slate-800">Independent Consultant Check (ECA / ZRA)</div>
                <label class="flex items-center gap-2"><input type="checkbox" name="has_own_tpin" value="1" @checked(old('has_own_tpin', $c->has_own_tpin ?? false))> Has own ZRA TPIN</label>
                <label class="flex items-center gap-2"><input type="checkbox" name="provides_own_tools" value="1" @checked(old('provides_own_tools', $c->provides_own_tools ?? false))> Uses own tools &amp; controls own schedule</label>
                <label class="flex items-center gap-2"><input type="checkbox" name="invoice_based" value="1" @checked(old('invoice_based', $c->invoice_based ?? true))> Paid against commercial invoices (not payroll)</label>
            </div>
            <label class="flex items-center gap-2 text-xs text-slate-700"><input type="checkbox" name="is_resident" value="1" @checked(old('is_resident', $c->is_resident))> Resident in Zambia ({{ rtrim(rtrim(number_format(($rules?->wht_rate ?? 0.15) * 100, 2), '0'), '.') }}% WHT; otherwise {{ rtrim(rtrim(number_format(($rules?->wht_rate_non_resident ?? 0.2) * 100, 2), '0'), '.') }}%)</label>
            <div>
                <input name="wht_rate_percent" type="number" step="0.01" min="0" max="50" value="{{ old('wht_rate_percent', $c->wht_rate !== null ? round($c->wht_rate * 100, 2) : '') }}" placeholder="Own WHT rate % (optional)" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <p class="text-[11px] text-slate-400 mt-0.5">Only with a ZRA exemption or reduced-rate certificate.</p>
            </div>
            @php
                $conBozBanks = \App\Models\Bank::query()
                    ->where('is_active', true)
                    ->orderByRaw("CASE WHEN category = 'commercial_bank' THEN 0 ELSE 1 END")
                    ->orderBy('short_name')
                    ->get(['short_name', 'category']);
                $conCommBanks = $conBozBanks->where('category', 'commercial_bank')->pluck('short_name')->values();
                $conOtherBanks = $conBozBanks->where('category', '!=', 'commercial_bank')->pluck('short_name')->values();
                if ($conCommBanks->isEmpty()) {
                    $conCommBanks = collect(['AB Bank', 'ABSA', 'Access', 'BOC', 'Citibank', 'Ecobank', 'FAB', 'FCB', 'FNB', 'Indo-Zambia', 'Stanbic', 'Stanchart', 'UBA', 'Zanaco', 'ZICB']);
                }
                if ($conOtherBanks->isEmpty()) {
                    $conOtherBanks = collect(['Natsave', 'ZNBS']);
                }
            @endphp
            <div class="space-y-2" x-data="{ method: @js(old('payment_method', $c->payment_method ?: 'bank')) }">
                <select name="payment_method" x-model="method" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm" aria-label="Payment method">
                    @foreach(\App\Models\BankDetailChange::PAYMENT_METHODS as $key => $label)<option value="{{ $key }}" @selected(old('payment_method', $c->payment_method) === $key)>{{ $label }}</option>@endforeach
                </select>
                <div x-show="method === 'bank'" x-cloak class="space-y-2">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                        <select name="bank_name" :disabled="method !== 'bank'" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                            <option value="">Select bank…</option>
                            <optgroup label="Commercial Banks">
                                @foreach($conCommBanks as $b)
                                    <option value="{{ $b }}" @selected(old('bank_name', $c->bank_name) === $b)>{{ $b }}</option>
                                @endforeach
                            </optgroup>
                            <optgroup label="Building Society &amp; Savings Bank">
                                @foreach($conOtherBanks as $b)
                                    <option value="{{ $b }}" @selected(old('bank_name', $c->bank_name) === $b)>{{ $b }}</option>
                                @endforeach
                            </optgroup>
                        </select>
                        <input name="bank_branch" :disabled="method !== 'bank'" value="{{ old('bank_branch', $c->bank_branch) }}" placeholder="Search branch or type custom…" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                        <input name="bank_code" :disabled="method !== 'bank'" value="{{ old('bank_code', $c->bank_code) }}" placeholder="Bank code" class="rounded-lg border border-slate-300 bg-slate-50 px-3 py-2 text-xs font-mono">
                        <input name="bank_swift_code" :disabled="method !== 'bank'" value="{{ old('bank_swift_code', $c->bank_swift_code) }}" placeholder="SWIFT / BIC" class="rounded-lg border border-slate-300 bg-slate-50 px-3 py-2 text-xs font-mono uppercase">
                        <input name="bank_sort_code" :disabled="method !== 'bank'" value="{{ old('bank_sort_code', $c->bank_sort_code) }}" placeholder="Sort code" class="rounded-lg border border-slate-300 px-3 py-2 text-xs font-mono">
                    </div>
                </div>
                <input x-show="method !== 'cash'" x-cloak name="bank_account_no" :disabled="method === 'cash'" value="{{ old('bank_account_no', $c->bank_account_no) }}"
                       :placeholder="method === 'mobile_money' ? 'Mobile money number (097/077/057…)' : 'Account number'"
                       @input="if (method === 'mobile_money') { const d = ($event.target.value || '').replace(/\D+/g, ''); const p = d.startsWith('260') ? d.slice(3, 5) : (d.startsWith('0') ? d.slice(1, 3) : d.slice(0, 2)); const prov = $el.closest('form').querySelector('[data-zs-momo-provider]'); if (prov) { if (['97','77','57'].includes(p)) prov.value = 'Airtel Money'; else if (['96','76','56'].includes(p)) prov.value = 'MTN MoMo'; else if (['95','75','55'].includes(p)) prov.value = 'Zamtel Kwacha'; } }"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <select x-show="method === 'mobile_money'" x-cloak name="bank_name" data-zs-momo-provider :disabled="method !== 'mobile_money'" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                    <option value="">Select mobile money provider…</option>
                    @foreach(\App\Support\PaymentDetails::PROVIDERS as $p)
                        <option value="{{ $p['label'] }}" @selected(old('bank_name', $c->bank_name) === $p['label'])>{{ $p['label'] }}</option>
                    @endforeach
                </select>
            </div>
            @if($editing)
                <label class="flex items-center gap-2 text-xs text-slate-700"><input type="checkbox" name="is_active" value="1" @checked($c->is_active)> Active</label>
            @endif
            <div class="flex gap-2">
                <button class="flex-1 px-4 py-2.5 rounded-lg bg-navy hover:bg-navy-800 text-white text-sm font-semibold">{{ $editing ? 'Save changes' : 'Add contractor' }}</button>
                @if($editing)<a href="{{ route('contractors.index', ['period' => $period]) }}" class="px-4 py-2.5 rounded-lg text-sm text-slate-600">Cancel</a>@endif
            </div>
        </form>
    </div>
</div>
@endsection
