@php
    // Super Admin → Legal pages can override any of these; otherwise the built-in text is shown.
    $legalKey = $legalKey ?? null;
    $legalSaved = fn (string $field) => $legalKey ? \App\Support\Cms::saved("legal.{$legalKey}.{$field}") : null;
    $cmsBody = $legalSaved('body');
    $legalLinks = [
        ['route' => 'legal.terms', 'label' => 'Terms & Conditions'],
        ['route' => 'legal.privacy', 'label' => 'Privacy Policy'],
        ['route' => 'legal.data-policy', 'label' => 'Data & Security Policy'],
        ['route' => 'legal.cookies', 'label' => 'Cookie Policy'],
        ['route' => 'legal.dpa', 'label' => 'Data Processing Agreement'],
    ];
@endphp

@include('partials.marketing.page-hero', [
    'eyebrow' => 'Legal & Governance',
    'title' => $legalSaved('title') ?? $pageTitle,
    'subtitle' => $legalSaved('subtitle') ?? $pageSubtitle,
    'intro' => $legalSaved('intro') ?? $pageIntro,
])

<section class="bg-white">
    <div class="max-w-7xl mx-auto px-6 lg:px-12 py-16 lg:py-20 grid lg:grid-cols-4 gap-10 items-start">
        {{-- Legal Navigation Sidebar --}}
        <aside class="lg:sticky lg:top-8 space-y-4">
            <div class="keep-left border border-slate-200 bg-slate-50 p-5">
                <p class="text-xs font-bold uppercase tracking-widest text-slate-400">Legal Documents</p>
                <nav class="mt-3 space-y-1 text-sm">
                    @foreach($legalLinks as $item)
                        <a href="{{ route($item['route']) }}"
                           class="block px-3 py-2 font-medium transition {{ request()->routeIs($item['route']) ? 'bg-navy-900 text-white' : 'text-slate-700 hover:bg-white hover:text-navy-900' }}">
                            {{ $item['label'] }}
                        </a>
                    @endforeach
                </nav>
            </div>

            <div class="keep-left border-l-4 border-accent bg-sky-50/80 p-4 text-xs text-slate-600 leading-relaxed">
                <p class="font-bold text-navy-900 uppercase tracking-wider text-[11px]">Jurisdiction & Version</p>
                <p class="mt-1">Republic of Zambia</p>
                <p class="mt-0.5">Effective: <strong>{{ $legalSaved('effective') ?? $effectiveDate ?? 'December 2026' }}</strong></p>
            </div>
        </aside>

        {{-- Legal Content Body --}}
        <article class="keep-left lg:col-span-3 space-y-8 text-slate-700 leading-relaxed text-[15px]">
            @if($cmsBody)
                <div class="pub-body">{{ new \Illuminate\Support\HtmlString(\App\Support\RichText::clean($cmsBody)) }}</div>
            @else
                <!--cms-legal-body-->{{ $slot }}<!--/cms-legal-body-->
            @endif

            <div class="mt-12 border border-slate-200 bg-slate-50 p-6">
                <p class="text-sm font-bold text-navy-900">Questions about this policy?</p>
                <p class="mt-1 text-sm text-slate-600">
                    Contact our compliance & privacy team at
                    <a href="mailto:{{ cms('site.email') }}" class="font-semibold text-navy-900 underline hover:text-accent">{{ cms('site.email') }}</a>.
                </p>
                <p class="mt-3 text-xs text-slate-400">
                    Disclaimer: These legal documents are tailored for ZamSmart Payroll's operations under Zambian law (including the Data Protection Act No. 3 of 2021 and Employment Code Act No. 3 of 2019). Employers should consult qualified legal or tax counsel regarding their specific statutory obligations.
                </p>
            </div>
        </article>
    </div>
</section>
