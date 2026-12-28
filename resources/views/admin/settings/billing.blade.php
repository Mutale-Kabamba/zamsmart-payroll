@extends('layouts.app')
@section('title', 'Plan & Billing — ZamSmart Payroll')

@section('content')
<div class="mb-6 flex flex-col sm:flex-row sm:items-end justify-between gap-3">
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-slate-900">Plan &amp; Billing</h1>
        <p class="text-sm text-slate-500">No forced upgrades — pay per extra active employee mid-month, or save 2 months with annual billing.</p>
    </div>
    <a href="{{ route('pricing') }}" target="_blank" class="text-sm font-semibold text-accent hover:underline">Compare full feature matrix ↗</a>
</div>

@if(session('upgrade_prompt'))
    <div class="mb-5 rounded-xl border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-900 font-medium">
        {{ session('upgrade_prompt') }}
    </div>
@endif

@if($freePromoActive)
    <div class="mb-6 rounded-xl border border-sky-200 bg-sky-50 p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <p class="text-xs font-bold uppercase tracking-wider text-accent">Free Launch Access</p>
            <h2 class="text-lg font-bold text-navy-900 mt-0.5">All features are unlocked free until {{ $freeUntil->format('j F Y') }}</h2>
            <p class="text-sm text-slate-600 mt-1">{{ $freeDaysLeft }} {{ Str::plural('day', $freeDaysLeft) }} left. Choose a plan before {{ $freeUntil->format('j M Y') }} to keep your preferred modules active — after that, features lock per subscription tier.</p>
        </div>
        <span class="shrink-0 rounded-full bg-navy-900 text-white px-4 py-1.5 text-xs font-bold tabular-nums">{{ $freeDaysLeft }} days left</span>
    </div>
@endif

{{-- Current Status --}}
<div class="grid sm:grid-cols-3 gap-4 mb-8">
    <div class="bg-white rounded-xl border border-slate-200 p-5">
        <p class="text-xs uppercase tracking-wider text-slate-400 font-semibold">Current Access</p>
        <p class="text-xl font-bold text-navy-900 mt-1">{{ $access['label'] }}</p>
        <p class="text-xs text-slate-500 mt-1">
            @if($access['until']) Until {{ \Carbon\Carbon::parse($access['until'])->format('j M Y') }} @else Choose a plan to unlock more features @endif
        </p>
    </div>
    <div class="bg-white rounded-xl border border-slate-200 p-5">
        <p class="text-xs uppercase tracking-wider text-slate-400 font-semibold">Active Employees</p>
        <p class="text-xl font-bold text-navy-900 mt-1 tabular-nums">{{ $activeStaff }}</p>
        <p class="text-xs text-slate-500 mt-1">Used to calculate included staff &amp; overages</p>
    </div>
    <div class="bg-white rounded-xl border border-slate-200 p-5">
        <p class="text-xs uppercase tracking-wider text-slate-400 font-semibold">Bureau Discount</p>
        <p class="text-xl font-bold text-navy-900 mt-1 tabular-nums">{{ $subscription->bureau_discount_pct }}%</p>
        <p class="text-xs text-slate-500 mt-1">20% off for partner firms managing 5+ clients</p>
    </div>
</div>

{{-- Choose Plan / Generate Invoice --}}
<div class="bg-white rounded-xl border border-slate-200 p-6 mb-8" x-data="{ cycle: 'monthly' }">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-5">
        <div>
            <h2 class="text-base font-bold text-slate-900">Choose a Plan</h2>
            <p class="text-xs text-slate-500">Live estimates include your {{ $activeStaff }} active {{ Str::plural('employee', $activeStaff) }}.</p>
        </div>
        <div class="inline-flex rounded-lg border border-slate-200 bg-slate-50 p-1">
            <button type="button" @click="cycle = 'monthly'" :class="cycle === 'monthly' ? 'bg-navy-900 text-white' : 'text-slate-600'" class="px-3 py-1.5 rounded-md text-xs font-semibold">Monthly</button>
            <button type="button" @click="cycle = 'annual'" :class="cycle === 'annual' ? 'bg-navy-900 text-white' : 'text-slate-600'" class="px-3 py-1.5 rounded-md text-xs font-semibold">Annual (2 mo free)</button>
        </div>
    </div>

    <div class="grid md:grid-cols-3 gap-4">
        @foreach(['starter', 'growth', 'enterprise'] as $slug)
            @php $plan = config("plans.plans.{$slug}"); $m = $previews[$slug]['monthly']; $a = $previews[$slug]['annual']; @endphp
            <div class="rounded-xl border {{ $plan['popular'] ? 'border-accent bg-sky-50/40' : 'border-slate-200' }} p-5 flex flex-col">
                <div class="flex items-center justify-between gap-2">
                    <h3 class="font-bold text-navy-900">{{ $plan['name'] }}</h3>
                    @if($plan['popular'])<span class="text-[10px] font-bold uppercase px-2 py-0.5 rounded-full bg-accent text-white">Popular</span>@endif
                </div>
                <p class="text-xs text-slate-500 mt-1">Up to {{ $plan['included_staff'] }} staff · +K{{ $plan['extra_staff_rate'] }}/extra/mo</p>

                <div class="mt-4 tabular-nums" x-show="cycle === 'monthly'">
                    <span class="text-2xl font-bold text-navy-900">K{{ number_format($m['total_amount'], 0) }}</span><span class="text-xs text-slate-500">/mo</span>
                    @if($m['extra_staff'] > 0)
                        <p class="text-[11px] text-amber-700 mt-0.5">Includes {{ $m['extra_staff'] }} extra staff (+K{{ number_format($m['extra_staff_amount'], 0) }})</p>
                    @endif
                </div>
                <div class="mt-4 tabular-nums" x-show="cycle === 'annual'" x-cloak>
                    <span class="text-2xl font-bold text-navy-900">K{{ number_format($a['total_amount'], 0) }}</span><span class="text-xs text-slate-500">/yr</span>
                    @if($a['extra_staff'] > 0)
                        <p class="text-[11px] text-amber-700 mt-0.5">Includes {{ $a['extra_staff'] }} extra staff (+K{{ number_format($a['extra_staff_amount'], 0) }})</p>
                    @endif
                </div>

                <form method="POST" action="{{ route('settings.billing.invoices.store') }}" class="mt-auto pt-4 space-y-2">
                    @csrf
                    <input type="hidden" name="plan_slug" value="{{ $slug }}">
                    <input type="hidden" name="billing_cycle" :value="cycle">
                    <select name="payment_method" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs">
                        @foreach(\App\Models\SubscriptionInvoice::PAYMENT_METHODS as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                    <button class="w-full rounded-lg {{ $plan['popular'] ? 'bg-accent hover:bg-accent-light' : 'bg-navy-900 hover:bg-navy-800' }} text-white py-2 text-xs font-semibold">Generate Invoice</button>
                </form>
            </div>
        @endforeach
    </div>

    <div class="mt-5 rounded-lg bg-slate-50 border border-slate-200 p-4 text-xs text-slate-600">
        <p class="font-bold text-slate-800 mb-1">Local Payment Details (ZMW)</p>
        <ul class="grid sm:grid-cols-2 gap-1">
            @foreach(config('plans.payment_instructions') as $line)
                <li>• {{ $line }}</li>
            @endforeach
        </ul>
    </div>
</div>

{{-- Invoices --}}
<div class="bg-white rounded-xl border border-slate-200 overflow-hidden mb-8">
    <div class="px-5 py-4 border-b border-slate-100">
        <h2 class="text-base font-bold text-slate-900">Invoices &amp; Payment Proofs</h2>
        @if($lencoEnabled)
            <p class="text-xs text-slate-500 mt-0.5">Pay online with mobile money or card through Lenco, and your plan turns on as soon as the payment is confirmed. Or pay by transfer and upload your proof.</p>
        @endif
    </div>
    @error('lenco')
        <div class="mx-5 mt-4 rounded-lg bg-rose-50 border border-rose-200 text-rose-800 px-3 py-2 text-xs">{{ $message }}</div>
    @enderror
    @if($pendingPayment && $pendingPayment->isOpen())
        <div class="mx-5 mt-4 rounded-lg bg-sky-50 border border-sky-200 text-sky-900 px-3 py-2 text-xs"
             x-data="{ status: 'waiting', message: 'Waiting for you to approve the payment on your phone…' }"
             x-init="const poll = async () => { const r = await fetch(@js(route('settings.billing.lenco.status', $pendingPayment)), { headers: { Accept: 'application/json' } }); const d = await r.json(); if (d.status === 'successful') { message = 'Payment received. Your plan is active.'; setTimeout(() => location.reload(), 1500); return; } if (d.status === 'failed' || d.status === 'amount_mismatch') { message = 'The payment did not go through' + (d.reason ? ': ' + d.reason : '.'); return; } setTimeout(poll, 5000); }; setTimeout(poll, 4000);">
            <span x-text="message"></span>
        </div>
    @endif
    <div class="divide-y divide-slate-100">
        @forelse($invoices as $inv)
            <div class="p-5 flex flex-col lg:flex-row lg:items-center gap-4">
                <div class="flex-1 min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="font-bold text-slate-900">{{ $inv->invoice_no }}</span>
                        <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold {{ match($inv->status) { 'paid' => 'bg-emerald-100 text-emerald-700', 'pending_verification' => 'bg-amber-100 text-amber-800', 'rejected' => 'bg-rose-100 text-rose-700', default => 'bg-slate-100 text-slate-700' } }}">{{ str_replace('_', ' ', ucfirst($inv->status)) }}</span>
                    </div>
                    <p class="text-xs text-slate-500 mt-0.5">
                        {{ ucfirst($inv->plan_slug) }} ({{ $inv->billing_cycle }}) · {{ $inv->period_start->format('d M Y') }} – {{ $inv->period_end->format('d M Y') }}
                        · {{ $inv->active_staff_count }} active staff
                        @if($inv->extra_staff_count > 0) ({{ $inv->extra_staff_count }} extra) @endif
                    </p>
                    <p class="text-sm font-bold text-navy-900 mt-1 tabular-nums">K{{ number_format($inv->total_amount, 2) }}</p>
                    @if($inv->admin_note)<p class="text-xs text-rose-600 mt-0.5">Note: {{ $inv->admin_note }}</p>@endif
                </div>
                @if($lencoEnabled && in_array($inv->status, ['unpaid', 'rejected'], true))
                    @php $singleUnpaid = $invoices->whereIn('status', ['unpaid', 'rejected'])->count() === 1; @endphp
                    <div class="flex flex-col gap-2 lg:w-80"
                         x-data="{
                             open: @js($singleUnpaid),
                             busy: false,
                             sending: false,
                             error: '',
                             notice: '',
                             phone: '',
                             operator: 'airtel',
                             detectOp() {
                                 const d = (this.phone || '').replace(/\D+/g, '');
                                 const p = d.startsWith('260') ? d.slice(3, 5) : (d.startsWith('0') ? d.slice(1, 3) : d.slice(0, 2));
                                 if (['97','77','57'].includes(p)) this.operator = 'airtel';
                                 else if (['96','76','56'].includes(p)) this.operator = 'mtn';
                                 else if (['95','75','55'].includes(p)) this.operator = 'zamtel';
                             }
                         }">
                        <button type="button" @click="open = !open"
                                class="w-full px-3.5 py-2 rounded-lg bg-navy-900 hover:bg-navy-700 text-white text-xs font-semibold transition flex items-center justify-center gap-2">
                            <span>Pay K{{ number_format($inv->total_amount, 2) }} online</span>
                            <span class="text-[10px] opacity-75 font-normal">Lenco</span>
                        </button>
                        <div x-show="open" x-cloak class="rounded-xl border border-slate-200 bg-slate-50/60 p-3.5 space-y-3">
                            <form method="POST" action="{{ route('settings.billing.lenco.mobile-money', $inv) }}" @submit="sending = true" class="space-y-2">
                                @csrf
                                <div class="flex items-center justify-between">
                                    <p class="text-[11px] font-bold uppercase tracking-wider text-slate-600">Mobile Money Prompt</p>
                                    <span class="text-[10px] text-emerald-700 font-semibold">Instant</span>
                                </div>
                                <input name="phone" x-model="phone" @input="detectOp()" required inputmode="tel"
                                       pattern="(\+?260|0)[579][5-7][0-9]{7}" placeholder="097 / 077 / 057 / 096 / 095…"
                                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900">
                                <select name="operator" x-model="operator" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-2 text-xs text-slate-900">
                                    @foreach(\App\Models\LencoPayment::OPERATORS as $key => $label)
                                        <option value="{{ $key }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                                <button type="submit" :disabled="sending"
                                        class="w-full px-3 py-2 rounded-lg bg-navy-900 hover:bg-navy-700 disabled:opacity-60 text-white text-xs font-semibold transition">
                                    <span x-show="!sending">Send prompt to my phone</span>
                                    <span x-show="sending" x-cloak>Sending prompt…</span>
                                </button>
                            </form>

                            <div class="relative flex items-center py-0.5">
                                <div class="flex-1 border-t border-slate-200"></div>
                                <span class="px-2 text-[10px] font-semibold uppercase text-slate-400">or</span>
                                <div class="flex-1 border-t border-slate-200"></div>
                            </div>

                            <button type="button" :disabled="busy"
                                    class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white text-xs font-semibold text-slate-700 hover:bg-slate-50 disabled:opacity-60 transition"
                                    @click="busy = true; error = ''; notice = ''; lencoCheckout(@js(route('settings.billing.lenco.checkout', $inv)), @js(url('settings/billing/lenco/payments')), msg => notice = msg, err => error = err).catch(e => error = e.message).finally(() => busy = false)">
                                <span x-show="!busy">Pay by Visa / Mastercard / Wallet</span>
                                <span x-show="busy" x-cloak>Opening secure checkout…</span>
                            </button>

                            <p x-show="notice" x-cloak x-text="notice" class="rounded-lg bg-sky-50 border border-sky-200 px-2.5 py-1.5 text-[11px] text-sky-900"></p>
                            <p x-show="error" x-cloak x-text="error" class="rounded-lg bg-rose-50 border border-rose-200 px-2.5 py-1.5 text-[11px] text-rose-700"></p>
                            <p class="text-[10px] text-center text-slate-400">Secured by Lenco · Mobile Money &amp; Card</p>
                        </div>
                    </div>
                @endif
                @if(in_array($inv->status, ['unpaid', 'rejected'], true))
                    <form method="POST" action="{{ route('settings.billing.invoices.proof', $inv) }}" enctype="multipart/form-data" class="flex flex-col sm:flex-row gap-2 items-stretch sm:items-center">
                        @csrf
                        <select name="payment_method" class="rounded-lg border border-slate-300 px-2 py-1.5 text-xs">
                            @foreach(\App\Models\SubscriptionInvoice::PAYMENT_METHODS as $key => $label)
                                <option value="{{ $key }}" @selected($inv->payment_method === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                        <input name="payment_reference" required placeholder="MoMo / Bank ref" class="rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs">
                        <input type="file" name="proof" accept=".jpg,.jpeg,.png,.pdf" class="text-xs">
                        <button class="px-3 py-1.5 rounded-lg bg-navy-900 text-white text-xs font-semibold">Submit proof</button>
                    </form>
                @endif
            </div>
        @empty
            <div class="p-8 text-center text-sm text-slate-500">No invoices generated yet.</div>
        @endforelse
    </div>
</div>

{{-- Optional Done-For-You Setup --}}
<div class="bg-white rounded-xl border border-slate-200 p-5">
    <h2 class="text-base font-bold text-slate-900 mb-1">Optional Done-For-You Setup Pack</h2>
    <p class="text-xs text-slate-500 mb-3">Self-serve setup is always K0. Need our team to migrate your Excel sheets and configure schedules?</p>
    <form method="POST" action="{{ route('settings.billing.addons.store') }}" class="flex flex-col sm:flex-row gap-3">
        @csrf
        <select name="addon_key" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <option value="dfy_small">Done-For-You Setup (1–20 staff) — K1,500 one-off</option>
            <option value="dfy_medium">Done-For-You Setup (21–100 staff) — K3,000 one-off</option>
        </select>
        <input name="notes" maxlength="500" placeholder="Preferred call time or notes" class="flex-1 rounded-lg border border-slate-300 px-3 py-2 text-sm">
        <button class="px-4 py-2 rounded-lg bg-navy-900 text-white text-sm font-semibold">Request Setup</button>
    </form>
</div>
@if($lencoEnabled)
<script src="{{ config('services.lenco.widget_url') }}" defer></script>
<script>
    // Lenco popup: the server reserves the reference and amount; payment is only trusted after a server-side status check.
    async function lencoCheckout(checkoutUrl, statusBase, onStatus, onError) {
        const token = document.querySelector('meta[name="csrf-token"]')?.content;
        const res = await fetch(checkoutUrl, { method: 'POST', headers: { 'X-CSRF-TOKEN': token, Accept: 'application/json' } });
        const d = await res.json();
        if (!res.ok) throw new Error(d.message || 'Could not start the payment.');
        if (typeof LencoPay === 'undefined') throw new Error('The payment window did not load. Check your connection and try again.');

        const confirm = async (tries = 0) => {
            if (onStatus) onStatus('Confirming your payment with Lenco…');
            const r = await fetch(statusBase + '/' + d.payment_id, { headers: { Accept: 'application/json' } });
            const s = await r.json();
            if (s.status === 'successful') {
                if (onStatus) onStatus('Payment received! Activating your plan…');
                setTimeout(() => location.reload(), 900);
                return;
            }
            if (s.status === 'failed' || s.status === 'amount_mismatch') {
                const msg = 'The payment did not go through' + (s.reason ? ': ' + s.reason : '.');
                if (onError) onError(msg);
                return;
            }
            if (tries < 24) setTimeout(() => confirm(tries + 1), 5000); else location.reload();
        };

        LencoPay.getPaid({
            key: d.key, reference: d.reference, email: d.email, amount: d.amount, currency: d.currency,
            label: d.label, channels: ['card', 'mobile-money'],
            onSuccess: () => confirm(),
            onConfirmationPending: () => confirm(),
            onClose: () => {},
        });
    }
</script>
@endif
@endsection
