@extends('layouts.marketing')

@section('title', 'Pricing — ZamSmart Payroll (ZMW)')
@section('description', 'Simple Kwacha SaaS pricing for Zambian payroll. No forced upgrades, 2 months free on annual billing, local MTN/Airtel/Zamtel MoMo & Bank payments, and all features free until 1 April 2027.')

@php
    $plans = \App\Support\PlanCatalog::plans();
    $matrix = \App\Support\PlanCatalog::matrix();
    $addons = config('plans.addons');
    $gate = app(\App\Services\PlanGateService::class);
    $freeActive = $gate->isFreePromoActive();
    $freeUntilLabel = $gate->freeUntil()->format('j F Y');
@endphp

@section('content')
    @include('partials.marketing.page-hero', [
        'eyebrow' => 'Pricing (ZMW)',
        'title' => 'Simple Kwacha Pricing.',
        'subtitle' => 'No Forced Upgrades.',
        'intro' => 'Zero mandatory setup fee. Pay per extra employee mid-month, save 2 months with annual billing, and pay online via Lenco (MTN, Airtel, Zamtel MoMo & Card) or bank transfer. Promo & partner referral codes supported.',
    ])

    @if($freeActive)
        <section class="bg-accent text-white">
            <div class="max-w-7xl mx-auto px-6 lg:px-12 py-4 flex flex-col sm:flex-row items-center justify-between gap-3 text-sm">
                <p class="font-semibold text-center sm:text-left">
                    Launch Offer: <strong>All features are free until {{ $freeUntilLabel }}</strong> — pick a plan anytime before then to keep everything unlocked.
                </p>
                <a href="{{ route('register') }}" class="shrink-0 bg-navy-900 hover:bg-navy-800 text-white px-4 py-1.5 text-xs font-semibold uppercase tracking-wider transition">Start Free Now →</a>
            </div>
        </section>
    @endif

    {{-- Key highlights --}}
    <section class="bg-white border-b border-slate-200">
        <div class="max-w-7xl mx-auto px-6 lg:px-12 py-8 grid grid-cols-2 lg:grid-cols-4 gap-4 text-center sm:text-left">
            @foreach([
                ['No Forced Upgrades', 'Pay per extra employee mid-month'],
                ['Annual = 2 Months Free', 'Pay 10 months, get 12 months'],
                ['Local Payments', 'MTN, Airtel, Zamtel MoMo & Bank'],
                ['Self-Serve Setup: K0', 'Optional guided migration pack'],
            ] as [$h, $sub])
                <div class="keep-left border-l-4 border-accent bg-slate-50 px-4 py-3">
                    <p class="text-sm font-bold text-navy-900">{{ $h }}</p>
                    <p class="text-xs text-slate-600 mt-0.5">{{ $sub }}</p>
                </div>
            @endforeach
        </div>
    </section>

    {{-- Plan Cards --}}
    <section class="bg-slate-50 py-20" id="pricing-plans">
        <div class="max-w-7xl mx-auto px-6 lg:px-12">
            <div class="flex flex-col items-center text-center mb-12">
                <div class="inline-flex items-center bg-white border border-slate-200 p-1 shadow-sm" role="tablist" aria-label="Billing cycle">
                    <button type="button" data-billing-toggle="monthly" role="tab" aria-selected="true"
                            class="px-5 py-2 text-sm font-semibold transition bg-navy-900 text-white">Monthly</button>
                    <button type="button" data-billing-toggle="annual" role="tab" aria-selected="false"
                            class="px-5 py-2 text-sm font-semibold transition text-slate-600 hover:text-navy-900 flex items-center gap-2">
                        Annual <span class="bg-accent text-white text-[10px] font-bold uppercase px-1.5 py-0.5">Save 2 mo</span>
                    </button>
                </div>
                <p class="mt-3 text-xs text-slate-500">All prices in Zambian Kwacha (ZMW). New sign-ups after {{ $freeUntilLabel }} get a 14-day free trial with all features.</p>
            </div>

            <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-6 items-stretch">
                @foreach($plans as $slug => $plan)
                    <div class="keep-left relative flex flex-col bg-white border {{ $plan['popular'] ? 'border-accent ring-2 ring-accent/20 shadow-xl' : 'border-slate-200 shadow-sm' }} p-6">
                        @if($plan['popular'])
                            <span class="absolute -top-3 left-6 bg-accent text-white text-[10px] font-bold uppercase tracking-wider px-2.5 py-1">Most Popular</span>
                        @endif
                        <h2 class="text-xl font-bold text-navy-900">{{ $plan['name'] }}</h2>
                        <p class="mt-1 text-xs text-slate-500 min-h-[2.25rem]">{{ $plan['tagline'] }}</p>

                        <div class="mt-6 pb-6 border-b border-slate-100 tabular-nums">
                            @if($plan['monthly_price'] !== null)
                                <div data-price-view="monthly">
                                    <span class="text-4xl font-bold text-navy-900">K{{ number_format($plan['monthly_price']) }}</span>
                                    <span class="text-sm text-slate-500">/ month</span>
                                    <p class="text-xs text-slate-400 mt-1">Or K{{ number_format($plan['annual_price']) }} / year</p>
                                </div>
                                <div data-price-view="annual" class="hidden">
                                    <span class="text-4xl font-bold text-navy-900">K{{ number_format($plan['annual_price']) }}</span>
                                    <span class="text-sm text-slate-500">/ year</span>
                                    <p class="text-xs font-semibold text-emerald-700 mt-1">Save K{{ number_format($plan['annual_savings']) }} (2 months free)</p>
                                </div>
                            @else
                                <span class="text-3xl font-bold text-navy-900">Custom</span>
                                <p class="text-xs text-slate-500 mt-1">Tailored quote for groups &amp; bureaus</p>
                            @endif
                        </div>

                        <dl class="mt-5 space-y-2.5 text-sm flex-1">
                            <div class="flex justify-between gap-2">
                                <dt class="text-slate-500">Included staff</dt>
                                <dd class="font-semibold text-navy-900">{{ $plan['included_staff'] ? 'Up to '.$plan['included_staff'] : '150+ / Multi-Co' }}</dd>
                            </div>
                            <div class="flex justify-between gap-2">
                                <dt class="text-slate-500">Extra staff / mo</dt>
                                <dd class="font-semibold text-navy-900">{{ $plan['extra_staff_rate'] ? 'K'.$plan['extra_staff_rate'].' / staff' : 'Negotiated' }}</dd>
                            </div>
                            <div class="flex justify-between gap-2">
                                <dt class="text-slate-500">Anomaly checks</dt>
                                <dd class="font-semibold text-navy-900">{{ ucfirst($plan['anomaly_level']) }}</dd>
                            </div>
                            <div class="flex justify-between gap-2">
                                <dt class="text-slate-500">Support</dt>
                                <dd class="font-semibold text-navy-900">{{ $plan['support'] }}</dd>
                            </div>
                        </dl>

                        <div class="mt-6">
                            @if($slug === 'custom')
                                <a href="{{ route('contact.show') }}" class="block w-full text-center border-2 border-navy-900 text-navy-900 hover:bg-navy-900 hover:text-white py-2.5 text-sm font-semibold transition">Request Quote</a>
                            @else
                                <a href="{{ route('register') }}" class="block w-full text-center {{ $plan['popular'] ? 'bg-accent hover:bg-accent-light text-white' : 'bg-navy-900 hover:bg-navy-800 text-white' }} py-2.5 text-sm font-semibold transition">Start Free</a>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Complete Feature Matrix --}}
    <section class="bg-white py-20 border-t border-slate-200">
        <div class="max-w-7xl mx-auto px-6 lg:px-12">
            <div class="max-w-2xl mb-10">
                <p class="flex items-center gap-3 text-sm font-semibold uppercase tracking-widest text-accent"><span class="h-3 w-3 bg-accent"></span> Feature Matrix</p>
                <h2 class="mt-3 text-3xl font-bold tracking-tight text-navy-900">Everything mapped <span class="font-light text-accent">transparently.</span></h2>
                <p class="mt-2 text-slate-600 text-sm">Updated to reflect every live module in ZamSmart Payroll today.</p>
            </div>

            <div class="overflow-x-auto border border-slate-200">
                <table class="keep-left w-full text-sm text-left min-w-[760px]">
                    <thead class="bg-navy-900 text-white text-xs uppercase tracking-wider">
                        <tr>
                            <th class="px-4 py-3.5">Feature</th>
                            <th class="px-3 py-3.5 text-center">Status</th>
                            <th class="px-3 py-3.5 text-center">Starter</th>
                            <th class="px-3 py-3.5 text-center bg-accent text-white">Growth</th>
                            <th class="px-3 py-3.5 text-center">Enterprise</th>
                            <th class="px-3 py-3.5 text-center">Custom</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($matrix as $group => $rows)
                            <tr class="bg-sky-50 border-y border-slate-200">
                                <td colspan="6" class="px-4 py-2.5 text-xs font-bold uppercase tracking-wider text-navy-900">{{ $group }}</td>
                            </tr>
                            @foreach($rows as $row)
                                <tr class="border-b border-slate-100 hover:bg-slate-50/70">
                                    <td class="px-4 py-3 text-slate-800">{{ $row['label'] }}</td>
                                    <td class="px-3 py-3 text-center">
                                        <span class="inline-block px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider {{ $row['status'] === 'Live' ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">{{ $row['status'] }}</span>
                                    </td>
                                    @foreach($row['tiers'] as $i => $val)
                                        <td class="px-3 py-3 text-center font-semibold {{ $val === '—' ? 'text-slate-300' : ($i === 1 ? 'text-accent bg-accent/5' : 'text-navy-900') }}">{{ $val }}</td>
                                    @endforeach
                                </tr>
                            @endforeach
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    {{-- Optional Add-Ons --}}
    <section class="bg-slate-50 py-20 border-t border-slate-200">
        <div class="max-w-5xl mx-auto px-6 lg:px-12">
            <h2 class="text-2xl font-bold text-navy-900 mb-4">Optional Add-Ons &amp; Setup Packs</h2>
            <div class="overflow-x-auto bg-white border border-slate-200">
                <table class="keep-left w-full text-sm text-left">
                    <thead class="bg-navy-900 text-white text-xs uppercase tracking-wider">
                        <tr><th class="px-4 py-3">Add-On / Service</th><th class="px-4 py-3 text-right">Price (ZMW)</th><th class="px-4 py-3">Billing</th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($addons as $a)
                            <tr>
                                <td class="px-4 py-3 text-slate-800">{{ $a['label'] }}</td>
                                <td class="px-4 py-3 text-right font-bold text-navy-900 tabular-nums">{{ $a['price_label'] }}</td>
                                <td class="px-4 py-3 text-slate-500">{{ $a['billing'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    @include('partials.marketing.cta')
@endsection

@push('scripts')
<script>
(function () {
    const buttons = document.querySelectorAll('[data-billing-toggle]');
    const monthlyViews = document.querySelectorAll('[data-price-view="monthly"]');
    const annualViews = document.querySelectorAll('[data-price-view="annual"]');

    function setCycle(cycle) {
        const isAnnual = cycle === 'annual';
        buttons.forEach((btn) => {
            const active = btn.getAttribute('data-billing-toggle') === cycle;
            btn.setAttribute('aria-selected', active ? 'true' : 'false');
            btn.classList.toggle('bg-navy-900', active);
            btn.classList.toggle('text-white', active);
            btn.classList.toggle('text-slate-600', !active);
            btn.classList.toggle('hover:text-navy-900', !active);
        });
        monthlyViews.forEach((el) => el.classList.toggle('hidden', isAnnual));
        annualViews.forEach((el) => el.classList.toggle('hidden', !isAnnual));
    }

    buttons.forEach((btn) => {
        btn.addEventListener('click', () => setCycle(btn.getAttribute('data-billing-toggle')));
    });

    setCycle('monthly');
})();
</script>
@endpush

@push('schema')
<script type="application/ld+json">{!! json_encode([
    chr(64).'context' => 'https://schema.org',
    '@type' => 'Product',
    'name' => 'ZamSmart Payroll',
    'description' => 'Zambia-compliant cloud payroll, HR compliance, attendance, and employee self-service SaaS.',
    'offers' => collect(['starter', 'growth', 'enterprise'])->map(fn ($slug) => [
        '@type' => 'Offer',
        'name' => $plans[$slug]['name'].' Plan',
        'price' => (string) $plans[$slug]['monthly_price'],
        'priceCurrency' => 'ZMW',
        'url' => route('pricing'),
    ])->values()->all(),
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
@endpush
