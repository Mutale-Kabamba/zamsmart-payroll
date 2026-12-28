@extends('layouts.platform')

@section('title', 'Growth & Revenue Hub')

@section('content')
<div class="max-w-6xl mx-auto space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-2xl font-semibold text-slate-900">Growth &amp; Revenue Hub</h1>
            <p class="text-sm text-slate-600 mt-1">Live recurring revenue, expiring trials, upsell signals, and referral partner promo codes.</p>
        </div>
        <a href="{{ route('platform.billing.index') }}" class="inline-flex items-center px-3.5 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-sm font-medium text-slate-800 self-start sm:self-auto">
            Billing &amp; Invoices →
        </a>
    </div>

    {{-- Top Revenue KPIs --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-xl border border-slate-200 p-5">
            <p class="text-xs font-medium text-slate-500 uppercase tracking-wide">MRR</p>
            <p class="text-2xl font-bold text-slate-900 tabular-nums mt-1">K{{ number_format($mrr, 2) }}</p>
            <p class="text-xs text-slate-500 mt-1">ARR: K{{ number_format($arr, 2) }}</p>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-5">
            <p class="text-xs font-medium text-slate-500 uppercase tracking-wide">Collected This Month</p>
            <p class="text-2xl font-bold text-slate-900 tabular-nums mt-1">K{{ number_format($collectedThisMonth, 2) }}</p>
            <p class="text-xs text-slate-500 mt-1">All-time: K{{ number_format($collectedTotal, 2) }}</p>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-5">
            <p class="text-xs font-medium text-slate-500 uppercase tracking-wide">Trial Conversion</p>
            <p class="text-2xl font-bold text-slate-900 tabular-nums mt-1">{{ $conversionRate }}%</p>
            <p class="text-xs text-slate-500 mt-1">{{ $paidSubs->count() }} paid · {{ $trialSubs->count() }} trialing</p>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-5">
            <p class="text-xs font-medium text-slate-500 uppercase tracking-wide">Pending Invoices</p>
            <p class="text-2xl font-bold text-slate-900 tabular-nums mt-1">K{{ number_format($pendingValue, 2) }}</p>
            <p class="text-xs text-slate-500 mt-1">{{ $pendingCount }} awaiting payment/verification</p>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        {{-- Revenue by Plan --}}
        <div class="bg-white rounded-xl border border-slate-200 p-5 space-y-4">
            <h2 class="text-base font-semibold text-slate-900">Revenue by Plan</h2>
            @if (empty($planRows))
                <p class="text-sm text-slate-500">No active paid subscriptions yet.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead class="border-b border-slate-200">
                            <tr>
                                <th class="py-2 text-left text-xs font-semibold text-slate-500 uppercase">Plan</th>
                                <th class="py-2 text-right text-xs font-semibold text-slate-500 uppercase">Companies</th>
                                <th class="py-2 text-right text-xs font-semibold text-slate-500 uppercase">MRR</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($planRows as $row)
                                <tr>
                                    <td class="py-2.5 font-medium text-slate-900">{{ $row['name'] }}</td>
                                    <td class="py-2.5 text-right text-slate-700 tabular-nums">{{ $row['count'] }}</td>
                                    <td class="py-2.5 text-right font-medium text-slate-900 tabular-nums">K{{ number_format($row['mrr'], 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        {{-- Expiring Trials (next 14 days) --}}
        <div class="bg-white rounded-xl border border-slate-200 p-5 space-y-4">
            <h2 class="text-base font-semibold text-slate-900">Expiring Trials (Next 14 Days)</h2>
            @if ($expiringTrials->isEmpty())
                <p class="text-sm text-slate-500">No trials expiring in the next 14 days.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead class="border-b border-slate-200">
                            <tr>
                                <th class="py-2 text-left text-xs font-semibold text-slate-500 uppercase">Company</th>
                                <th class="py-2 text-left text-xs font-semibold text-slate-500 uppercase">Plan</th>
                                <th class="py-2 text-right text-xs font-semibold text-slate-500 uppercase">Ends</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($expiringTrials as $trial)
                                <tr>
                                    <td class="py-2.5 font-medium text-slate-900">{{ $trial->company?->name ?? '—' }}</td>
                                    <td class="py-2.5 text-slate-700">{{ $trial->planName() }}</td>
                                    <td class="py-2.5 text-right text-amber-800 font-medium tabular-nums">{{ $trial->trial_ends_at?->format('d M Y') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    {{-- Upsell Leads --}}
    <div class="bg-white rounded-xl border border-slate-200 p-5 space-y-4">
        <div>
            <h2 class="text-base font-semibold text-slate-900">Upsell Signals (≥80% of Included Staff)</h2>
            <p class="text-xs text-slate-500 mt-0.5">Active employers close to hitting their plan limit — ideal candidates to upgrade.</p>
        </div>
        @if ($upsellLeads->isEmpty())
            <p class="text-sm text-slate-500">No companies are close to their included staff limit right now.</p>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="border-b border-slate-200">
                        <tr>
                            <th class="py-2 text-left text-xs font-semibold text-slate-500 uppercase">Company</th>
                            <th class="py-2 text-left text-xs font-semibold text-slate-500 uppercase">Current Plan</th>
                            <th class="py-2 text-right text-xs font-semibold text-slate-500 uppercase">Active Staff</th>
                            <th class="py-2 text-right text-xs font-semibold text-slate-500 uppercase">Usage</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($upsellLeads as $lead)
                            <tr>
                                <td class="py-2.5 font-medium text-slate-900">{{ $lead['company'] }}</td>
                                <td class="py-2.5 text-slate-700">{{ $lead['plan'] }}</td>
                                <td class="py-2.5 text-right tabular-nums text-slate-800">{{ $lead['staff_count'] }} / {{ $lead['included_limit'] }}</td>
                                <td class="py-2.5 text-right">
                                    <span class="px-2 py-0.5 rounded-full text-xs font-medium {{ $lead['utilization_pct'] >= 100 ? 'bg-rose-50 text-rose-800' : 'bg-amber-50 text-amber-800' }}">
                                        {{ $lead['utilization_pct'] }}%
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    {{-- Referral Partners & Promo Codes --}}
    <div class="bg-white rounded-xl border border-slate-200 p-6 space-y-5">
        <div>
            <h2 class="text-base font-semibold text-slate-900">Accountant Referral Partners &amp; Promo Codes</h2>
            <p class="text-xs text-slate-500 mt-0.5">Generate shareable partner links and discount codes to incentivize accounting firms, auditors, and launch campaigns.</p>
        </div>

        <form action="{{ route('platform.growth.promos.store') }}" method="POST" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 items-end">
            @csrf
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Code</label>
                <input type="text" name="code" required placeholder="KPMG20" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm uppercase">
            </div>
            <div class="lg:col-span-2">
                <label class="block text-xs font-medium text-slate-700 mb-1">Campaign / Label</label>
                <input type="text" name="label" required placeholder="Partner Launch Offer" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Partner Name</label>
                <input type="text" name="partner_name" placeholder="Optional" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Disc %</label>
                    <input type="number" name="discount_pct" min="0" max="100" value="10" required class="w-full rounded-lg border border-slate-300 px-2.5 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Comm %</label>
                    <input type="number" name="commission_pct" min="0" max="50" value="10" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 text-sm">
                </div>
            </div>
            <div>
                <button type="submit" class="w-full px-4 py-2 rounded-lg bg-navy-900 hover:bg-navy-800 text-white text-sm font-medium">Add Code</button>
            </div>
        </form>

        @if ($promoCodes->isEmpty())
            <p class="text-sm text-slate-500">No promo or referral codes created yet.</p>
        @else
            <div class="overflow-x-auto border border-slate-200 rounded-lg">
                <table class="min-w-full text-sm">
                    <thead class="bg-slate-50 border-b border-slate-200">
                        <tr>
                            <th class="px-3.5 py-2.5 text-left text-xs font-semibold text-slate-600 uppercase">Code</th>
                            <th class="px-3.5 py-2.5 text-left text-xs font-semibold text-slate-600 uppercase">Campaign / Partner</th>
                            <th class="px-3.5 py-2.5 text-right text-xs font-semibold text-slate-600 uppercase">Discount</th>
                            <th class="px-3.5 py-2.5 text-right text-xs font-semibold text-slate-600 uppercase">Partner Comm.</th>
                            <th class="px-3.5 py-2.5 text-right text-xs font-semibold text-slate-600 uppercase">Earned</th>
                            <th class="px-3.5 py-2.5 text-right text-xs font-semibold text-slate-600 uppercase">Used</th>
                            <th class="px-3.5 py-2.5 text-left text-xs font-semibold text-slate-600 uppercase">Referral Link</th>
                            <th class="px-3.5 py-2.5 text-right text-xs font-semibold text-slate-600 uppercase">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($promoCodes as $promo)
                            <tr>
                                <td class="px-3.5 py-2.5 font-mono font-semibold text-slate-900">{{ $promo->code }}</td>
                                <td class="px-3.5 py-2.5">
                                    <p class="text-slate-900 font-medium">{{ $promo->label }}</p>
                                    @if ($promo->partner_name)
                                        <p class="text-xs text-slate-500">{{ $promo->partner_name }}</p>
                                    @endif
                                </td>
                                <td class="px-3.5 py-2.5 text-right tabular-nums text-slate-800">{{ $promo->discount_pct }}%</td>
                                <td class="px-3.5 py-2.5 text-right tabular-nums text-slate-800">{{ $promo->commission_pct }}%</td>
                                <td class="px-3.5 py-2.5 text-right tabular-nums font-medium text-teal-800">K{{ number_format((float) ($promoCommissions[$promo->id]['commission'] ?? 0), 2) }}</td>
                                <td class="px-3.5 py-2.5 text-right tabular-nums text-slate-700">{{ $promo->redemptions }}{{ $promo->max_redemptions ? ' / '.$promo->max_redemptions : '' }}</td>
                                <td class="px-3.5 py-2.5">
                                    <button
                                        type="button"
                                        onclick="navigator.clipboard?.writeText('{{ $promo->referralUrl() }}'); this.textContent='Copied!'; setTimeout(() => this.textContent='Copy Link', 1500)"
                                        class="text-xs font-medium text-teal-700 hover:text-teal-900"
                                    >Copy Link</button>
                                </td>
                                <td class="px-3.5 py-2.5 text-right whitespace-nowrap space-x-2">
                                    <form action="{{ route('platform.growth.promos.toggle', $promo) }}" method="POST" class="inline">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="text-xs font-medium {{ $promo->is_active ? 'text-amber-700 hover:text-amber-900' : 'text-teal-700 hover:text-teal-900' }}">
                                            {{ $promo->is_active ? 'Pause' : 'Activate' }}
                                        </button>
                                    </form>
                                    <form action="{{ route('platform.growth.promos.destroy', $promo) }}" method="POST" class="inline" onsubmit="return confirm('Delete this code?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-xs font-medium text-rose-700 hover:text-rose-900">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
@endsection
