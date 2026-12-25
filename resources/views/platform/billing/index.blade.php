@extends('layouts.platform')
@section('title', 'Billing & Subscriptions — ZamSmart Platform')

@section('content')
<div class="mb-6">
    <h1 class="text-2xl font-bold text-slate-900">Billing &amp; Subscriptions</h1>
    <p class="text-sm text-slate-500">
        Verify MoMo/Bank payment proofs and manage employer plan tiers. Strict privacy: only plan, aggregate staff count, and invoices are visible.
        @if($freePromoActive)
            <span class="font-semibold text-accent">Free launch access active until {{ $freeUntil->format('j F Y') }}.</span>
        @endif
    </p>
</div>

{{-- Invoices Queue --}}
<div class="bg-white rounded-xl border border-slate-200 overflow-hidden mb-8">
    <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
        <h2 class="text-base font-bold text-slate-900">Invoices @if($pendingCount > 0)<span class="ml-2 px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 text-xs">{{ $pendingCount }} pending proof</span>@endif</h2>
    </div>
    <div class="divide-y divide-slate-100">
        @forelse($invoices as $inv)
            <div class="p-4 flex flex-col lg:flex-row lg:items-center gap-3">
                <div class="flex-1 min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="font-bold text-slate-900">{{ $inv->invoice_no }}</span>
                        <span class="text-sm text-slate-600">{{ $inv->company?->name }}</span>
                        <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold {{ match($inv->status) { 'paid' => 'bg-emerald-100 text-emerald-700', 'pending_verification' => 'bg-amber-100 text-amber-800', 'rejected' => 'bg-rose-100 text-rose-700', default => 'bg-slate-100 text-slate-700' } }}">{{ str_replace('_', ' ', ucfirst($inv->status)) }}</span>
                    </div>
                    <p class="text-xs text-slate-500 mt-0.5 tabular-nums">
                        {{ ucfirst($inv->plan_slug) }} ({{ $inv->billing_cycle }}) · <strong>K{{ number_format($inv->total_amount, 2) }}</strong>
                        · {{ $inv->active_staff_count }} active staff
                        @if($inv->payment_reference) · Ref: <strong>{{ $inv->payment_reference }}</strong> ({{ $inv->payment_method }}) @endif
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    @if($inv->proof_path)
                        <a href="{{ route('platform.billing.invoices.proof', $inv) }}" class="px-3 py-1.5 rounded-lg border border-slate-300 text-xs font-semibold text-slate-700 hover:bg-slate-50">Download proof</a>
                    @endif
                    @if($inv->status === 'pending_verification')
                        <form method="POST" action="{{ route('platform.billing.invoices.approve', $inv) }}">@csrf
                            <button class="px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold">Approve &amp; Activate</button>
                        </form>
                        <form method="POST" action="{{ route('platform.billing.invoices.reject', $inv) }}" class="flex gap-1">@csrf
                            <input name="admin_note" required placeholder="Reason" class="rounded-lg border border-slate-300 px-2 py-1 text-xs w-32">
                            <button class="px-3 py-1.5 rounded-lg border border-rose-300 text-rose-700 text-xs font-semibold">Reject</button>
                        </form>
                    @endif
                </div>
            </div>
        @empty
            <div class="p-8 text-center text-sm text-slate-500">No invoices yet.</div>
        @endforelse
    </div>
</div>

{{-- Employer Subscriptions --}}
<div class="bg-white rounded-xl border border-slate-200 overflow-x-auto">
    <table class="w-full text-sm text-left">
        <thead class="bg-slate-50 text-xs uppercase text-slate-500 border-b border-slate-200">
            <tr>
                <th class="px-4 py-3">Employer</th>
                <th class="px-4 py-3">Active Staff</th>
                <th class="px-4 py-3">Access</th>
                <th class="px-4 py-3">Manage Subscription</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @foreach($companies as $row)
                @php $c = $row['company']; $sub = $row['subscription']; @endphp
                <tr>
                    <td class="px-4 py-3 font-semibold text-slate-900">{{ $c->name }}</td>
                    <td class="px-4 py-3 tabular-nums">{{ $row['active_staff'] }}</td>
                    <td class="px-4 py-3 text-xs text-slate-600">{{ $row['access']['label'] }}</td>
                    <td class="px-4 py-3">
                        <form method="POST" action="{{ route('platform.billing.subscriptions.update', $c) }}" class="flex flex-wrap gap-2 items-center">
                            @csrf @method('PATCH')
                            <select name="plan_slug" class="rounded border border-slate-300 px-2 py-1 text-xs">
                                @foreach(['starter', 'growth', 'enterprise', 'custom'] as $slug)
                                    <option value="{{ $slug }}" @selected(($sub?->plan_slug ?? 'growth') === $slug)>{{ ucfirst($slug) }}</option>
                                @endforeach
                            </select>
                            <select name="billing_cycle" class="rounded border border-slate-300 px-2 py-1 text-xs">
                                <option value="monthly" @selected(($sub?->billing_cycle ?? 'monthly') === 'monthly')>Monthly</option>
                                <option value="annual" @selected(($sub?->billing_cycle ?? 'monthly') === 'annual')>Annual</option>
                            </select>
                            <select name="status" class="rounded border border-slate-300 px-2 py-1 text-xs">
                                @foreach(['trialing', 'active', 'past_due', 'cancelled'] as $st)
                                    <option value="{{ $st }}" @selected(($sub?->status ?? 'trialing') === $st)>{{ ucfirst($st) }}</option>
                                @endforeach
                            </select>
                            <input type="number" name="bureau_discount_pct" min="0" max="100" value="{{ $sub?->bureau_discount_pct ?? 0 }}" placeholder="Disc %" class="w-16 rounded border border-slate-300 px-2 py-1 text-xs" title="Bureau discount %">
                            <button class="px-3 py-1 rounded bg-navy-900 text-white text-xs font-semibold">Save</button>
                        </form>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endsection
