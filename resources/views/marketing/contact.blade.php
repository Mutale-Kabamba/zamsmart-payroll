@extends('layouts.marketing')
@section('title', cms('contact.meta_title'))
@section('description', cms('contact.meta_description'))

@php($phoneDigits = preg_replace('/\D+/', '', (string) cms('site.phone')))

@section('content')
    @include('partials.marketing.page-hero', [
        'eyebrow' => 'Contact Us',
        'title' => cms('contact.hero_title'),
        'subtitle' => cms('contact.hero_subtitle'),
        'intro' => cms('contact.hero_intro'),
    ])

    <section class="bg-white">
        <div class="max-w-7xl mx-auto px-6 lg:px-12 py-20 grid lg:grid-cols-12 gap-12 items-start">
            {{-- Left Column: Direct Contact Info --}}
            <div class="lg:col-span-5 space-y-6">
                <div>
                    <p class="flex items-center gap-3 text-sm font-semibold uppercase tracking-widest text-accent">
                        <span class="h-3 w-3 bg-accent"></span> Direct channels
                    </p>
                    <h2 class="mt-4 text-3xl font-bold tracking-tight text-navy-900">{{ cms('contact.channels_heading') }} <span class="font-light text-accent">{{ cms('contact.channels_heading_accent') }}</span></h2>
                    <p class="mt-3 text-slate-600 leading-relaxed">
                        {{ cms('contact.channels_intro') }}
                    </p>
                </div>

                <div class="grid gap-px bg-sky-200 border border-sky-200">
                    <div class="keep-left bg-sky-50 p-5">
                        <p class="text-[11px] font-bold uppercase tracking-widest text-accent">Email</p>
                        <p class="mt-1 text-base font-semibold text-navy-900 break-all">
                            <a href="mailto:{{ cms('site.email') }}" class="hover:text-accent transition">{{ cms('site.email') }}</a>
                        </p>
                        <p class="mt-0.5 text-xs text-slate-500">{{ cms('site.email_note') }}</p>
                    </div>
                    <div class="keep-left bg-sky-50 p-5">
                        <p class="text-[11px] font-bold uppercase tracking-widest text-accent">Phone & WhatsApp</p>
                        <p class="mt-1 text-base font-semibold text-navy-900 tabular-nums">
                            <button type="button" id="open-phone-prompt"
                                class="text-left hover:text-accent underline decoration-accent/50 underline-offset-4 transition cursor-pointer">
                                {{ cms('site.phone') }}
                            </button>
                        </p>
                        <p class="mt-0.5 text-xs text-slate-500">Tap to Call or open WhatsApp • {{ cms('site.hours') }}</p>
                    </div>
                    <div class="keep-left bg-sky-50 p-5">
                        <p class="text-[11px] font-bold uppercase tracking-widest text-accent">Office</p>
                        <p class="mt-1 text-base font-semibold text-navy-900">{{ cms('site.office') }}</p>
                        <p class="mt-0.5 text-xs text-slate-500">{{ cms('site.office_detail') }}</p>
                    </div>
                </div>

                <div class="keep-left border-l-4 border-accent bg-slate-50 p-5 text-sm text-slate-600">
                    <p class="font-bold text-navy-900">Ready to onboard your company?</p>
                    <p class="mt-1">Skip the back-and-forth and submit your company details for ZamSmart verification right away.</p>
                    @if(Route::has('register'))
                        <a href="{{ route('register') }}" class="mt-3 inline-flex items-center gap-1.5 font-semibold text-accent hover:text-navy-900 transition">
                            Register your company <span aria-hidden="true">→</span>
                        </a>
                    @endif
                </div>
            </div>

            {{-- Right Column: Send Email Form --}}
            <div class="lg:col-span-7">
                <div class="keep-left bg-white border border-slate-200 shadow-xl shadow-navy-950/5 p-6 sm:p-10">
                    <h3 class="text-2xl font-bold text-navy-900">Send us a message</h3>
                    <p class="mt-1 text-sm text-slate-500">Fill in the form below and your inquiry will go straight to our team.</p>

                    @if(session('success'))
                        <div class="mt-6 border-l-4 border-emerald-500 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800" role="status">
                            {{ session('success') }}
                        </div>
                    @endif

                    @if($errors->any())
                        <div class="mt-6 border-l-4 border-rose-500 bg-rose-50 px-4 py-3 text-sm text-rose-700" role="alert">
                            <ul class="list-disc pl-5 space-y-1">
                                @foreach($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('contact.send') }}" class="mt-6 space-y-5">
                        @csrf
                        {{-- Honeypot field (hidden from humans) --}}
                        <div class="hidden" aria-hidden="true">
                            <label for="website">Website</label>
                            <input id="website" name="website" type="text" tabindex="-1" autocomplete="off">
                        </div>

                        <div class="grid sm:grid-cols-2 gap-5">
                            <div>
                                <label for="name" class="block text-sm font-semibold text-navy-900 mb-1.5">Full Name *</label>
                                <input id="name" name="name" type="text" value="{{ old('name') }}" required placeholder="e.g. Chanda Mulenga"
                                       class="w-full border border-slate-300 px-4 py-2.5 text-sm focus:border-accent focus:outline-none focus:ring-4 focus:ring-accent/15">
                            </div>
                            <div>
                                <label for="email" class="block text-sm font-semibold text-navy-900 mb-1.5">Work Email *</label>
                                <input id="email" name="email" type="email" value="{{ old('email') }}" required placeholder="you@company.co.zm"
                                       class="w-full border border-slate-300 px-4 py-2.5 text-sm focus:border-accent focus:outline-none focus:ring-4 focus:ring-accent/15">
                            </div>
                            <div>
                                <label for="phone" class="block text-sm font-semibold text-navy-900 mb-1.5">Phone / WhatsApp</label>
                                <input id="phone" name="phone" type="text" value="{{ old('phone') }}" placeholder="e.g. +260 977 000 000"
                                       class="w-full border border-slate-300 px-4 py-2.5 text-sm focus:border-accent focus:outline-none focus:ring-4 focus:ring-accent/15">
                            </div>
                            <div>
                                <label for="company" class="block text-sm font-semibold text-navy-900 mb-1.5">Company Name</label>
                                <input id="company" name="company" type="text" value="{{ old('company') }}" placeholder="e.g. ZamSmart SME Ltd"
                                       class="w-full border border-slate-300 px-4 py-2.5 text-sm focus:border-accent focus:outline-none focus:ring-4 focus:ring-accent/15">
                            </div>
                        </div>

                        <div>
                            <label for="topic" class="block text-sm font-semibold text-navy-900 mb-1.5">How can we help? *</label>
                            <select id="topic" name="topic" required
                                    class="w-full border border-slate-300 bg-white px-4 py-2.5 text-sm focus:border-accent focus:outline-none focus:ring-4 focus:ring-accent/15">
                                @foreach(\App\Models\Inquiry::TOPICS as $t)
                                    <option value="{{ $t }}" @selected(old('topic', request()->query('topic')) === $t)>{{ $t }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="message" class="block text-sm font-semibold text-navy-900 mb-1.5">Message *</label>
                            <textarea id="message" name="message" rows="5" required placeholder="Tell us about your team size, payroll needs, or any questions you have..."
                                      class="w-full border border-slate-300 px-4 py-2.5 text-sm focus:border-accent focus:outline-none focus:ring-4 focus:ring-accent/15">{{ old('message') }}</textarea>
                        </div>

                        <div class="pt-1 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                            <p class="text-xs text-slate-500">
                                Protected under our <a href="{{ route('legal.privacy') }}" class="underline hover:text-accent">Privacy Policy</a>.
                            </p>
                            <button type="submit" class="inline-flex items-center justify-center gap-2 bg-navy-900 hover:bg-navy-700 text-white font-semibold px-8 py-3 text-sm transition">
                                <span>Send Message</span>
                                <span aria-hidden="true">→</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </section>

    {{-- Call or WhatsApp Choice Modal --}}
    <div id="phone-prompt-modal" class="fixed inset-0 z-50 hidden items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="phone-prompt-title">
        <div id="phone-prompt-backdrop" class="fixed inset-0 bg-navy-950/60 backdrop-blur-[2px]"></div>
        <div class="relative z-10 w-full max-w-sm bg-white border border-slate-200 shadow-2xl p-6 text-center">
            <p class="text-xs font-bold uppercase tracking-widest text-accent">Contact ZamSmart</p>
            <h3 id="phone-prompt-title" class="mt-1 text-xl font-bold text-navy-900 tabular-nums">{{ cms('site.phone') }}</h3>
            <p class="mt-1 text-sm text-slate-500">Choose how you would like to reach us:</p>

            <div class="mt-6 grid grid-cols-2 gap-3">
                <a href="tel:+{{ $phoneDigits }}" id="phone-choice-call"
                   class="flex flex-col items-center justify-center gap-2 bg-navy-900 hover:bg-navy-700 text-white px-4 py-4 font-semibold text-sm transition">
                    <svg class="w-6 h-6 text-accent" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/>
                    </svg>
                    <span>Call</span>
                </a>
                <a href="https://wa.me/{{ $phoneDigits }}?text={{ rawurlencode(cms('site.whatsapp_greeting')) }}"
                   target="_blank" rel="noopener" id="phone-choice-whatsapp"
                   class="flex flex-col items-center justify-center gap-2 bg-emerald-600 hover:bg-emerald-700 text-white px-4 py-4 font-semibold text-sm transition">
                    <svg class="w-6 h-6 text-white" fill="currentColor" viewBox="0 0 24 24">
                        <path d="M12.031 2c-5.516 0-9.969 4.453-9.969 9.969 0 1.766.469 3.484 1.344 5l-1.406 5.156 5.281-1.391c1.469.797 3.109 1.219 4.75 1.219 5.516 0 9.969-4.453 9.969-9.984S17.547 2 12.031 2zm5.828 14.078c-.25.703-1.438 1.344-2 1.422-.516.078-1.172.109-1.891-.125-.438-.141-1-.328-1.719-.641-3.031-1.312-5-4.359-5.156-4.562-.141-.203-1.234-1.641-1.234-3.125s.781-2.219 1.062-2.516c.281-.297.609-.375.812-.375s.406.016.594.016c.188 0 .438-.078.688.531.25.609.859 2.109.938 2.266.078.156.125.344.031.547-.094.203-.141.328-.297.5-.156.172-.312.391-.453.516-.156.141-.312.297-.141.594.172.297.781 1.281 1.672 2.078 1.156 1.031 2.125 1.344 2.422 1.5.297.141.469.125.641-.078.172-.203.75-.875.953-1.172.203-.297.406-.25.672-.156.281.094 1.75.828 2.047.984.297.141.5.219.578.344.078.125.078.719-.172 1.422z"/>
                    </svg>
                    <span>WhatsApp</span>
                </a>
            </div>

            <button type="button" id="close-phone-prompt" class="mt-4 text-xs font-semibold text-slate-400 hover:text-slate-700 transition">
                Cancel
            </button>
        </div>
    </div>
@endsection

@push('schema')
<script type="application/ld+json">{!! json_encode([
    chr(64).'context' => 'https://schema.org',
    '@type' => 'ContactPage',
    'name' => 'Contact ZamSmart Payroll',
    'url' => route('contact.show'),
    'mainEntity' => [
        '@type' => 'LocalBusiness',
        'name' => 'ZamSmart Payroll',
        'email' => 'zamsmartpayroll@gmail.com',
        'telephone' => '+260772640546',
        'address' => [
            '@type' => 'PostalAddress',
            'streetAddress' => 'Cairo Road Business District',
            'addressLocality' => 'Lusaka',
            'addressRegion' => 'Lusaka Province',
            'addressCountry' => 'ZM',
        ],
        'areaServed' => \App\Support\ZambiaPlaces::schemaAreaServed(),
        'openingHours' => 'Mo-Fr 08:00-17:00',
    ],
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
@endpush

@push('scripts')
<script>
(function () {
    const modal = document.getElementById('phone-prompt-modal');
    const openBtn = document.getElementById('open-phone-prompt');
    const closeBtn = document.getElementById('close-phone-prompt');
    const backdrop = document.getElementById('phone-prompt-backdrop');
    if (!modal || !openBtn) return;

    const open = () => { modal.classList.remove('hidden'); modal.classList.add('flex'); };
    const close = () => { modal.classList.add('hidden'); modal.classList.remove('flex'); };

    openBtn.addEventListener('click', open);
    closeBtn?.addEventListener('click', close);
    backdrop?.addEventListener('click', close);
    document.getElementById('phone-choice-call')?.addEventListener('click', close);
    document.getElementById('phone-choice-whatsapp')?.addEventListener('click', close);
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape') close(); });
})();
</script>
@endpush
