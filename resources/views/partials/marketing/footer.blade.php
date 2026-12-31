@php
    $socials = collect([
        'facebook' => ['Facebook', 'M22 12a10 10 0 10-11.56 9.88v-6.99H7.9V12h2.54V9.8c0-2.5 1.49-3.89 3.78-3.89 1.09 0 2.24.2 2.24.2v2.46h-1.26c-1.24 0-1.63.77-1.63 1.56V12h2.78l-.44 2.89h-2.34v6.99A10 10 0 0022 12z'],
        'linkedin' => ['LinkedIn', 'M20.45 20.45h-3.56v-5.57c0-1.33-.02-3.04-1.85-3.04-1.85 0-2.14 1.45-2.14 2.94v5.67H9.35V9h3.41v1.56h.05c.48-.9 1.64-1.85 3.37-1.85 3.6 0 4.27 2.37 4.27 5.46v6.28zM5.34 7.43a2.06 2.06 0 110-4.13 2.06 2.06 0 010 4.13zM7.12 20.45H3.56V9h3.56v11.45z'],
        'x' => ['X', 'M18.24 2.25h3.31l-7.23 8.26 8.5 11.24h-6.66l-5.21-6.82-5.97 6.82H1.67l7.73-8.84L1.25 2.25h6.83l4.71 6.23 5.45-6.23zm-1.16 17.52h1.83L7.08 4.13H5.12l11.96 15.64z'],
        'instagram' => ['Instagram', 'M12 2.16c3.2 0 3.58.01 4.85.07 3.25.15 4.77 1.69 4.92 4.92.06 1.27.07 1.65.07 4.85s-.01 3.58-.07 4.85c-.15 3.23-1.66 4.77-4.92 4.92-1.27.06-1.65.07-4.85.07s-3.58-.01-4.85-.07c-3.26-.15-4.77-1.7-4.92-4.92C2.17 15.58 2.16 15.2 2.16 12s.01-3.58.07-4.85C2.38 3.92 3.9 2.38 7.15 2.23 8.42 2.17 8.8 2.16 12 2.16zM12 7a5 5 0 100 10 5 5 0 000-10zm0 8.2a3.2 3.2 0 110-6.4 3.2 3.2 0 010 6.4zm5.2-9.6a1.2 1.2 0 100 2.4 1.2 1.2 0 000-2.4z'],
        'youtube' => ['YouTube', 'M23.5 6.2a3 3 0 00-2.1-2.1C19.5 3.6 12 3.6 12 3.6s-7.5 0-9.4.5A3 3 0 00.5 6.2 31 31 0 000 12a31 31 0 00.5 5.8 3 3 0 002.1 2.1c1.9.5 9.4.5 9.4.5s7.5 0 9.4-.5a3 3 0 002.1-2.1A31 31 0 0024 12a31 31 0 00-.5-5.8zM9.6 15.6V8.4l6.3 3.6-6.3 3.6z'],
    ])->map(fn ($s, $key) => ['label' => $s[0], 'path' => $s[1], 'url' => cms("site.social_{$key}")])->filter(fn ($s) => filled($s['url']));
@endphp
<footer class="relative overflow-hidden bg-navy-950 text-white/60">
    <div class="pointer-events-none absolute right-[15%] top-0 h-full w-48 bg-gradient-to-b from-accent/10 to-transparent clip-shard-b"></div>
    <div class="relative max-w-7xl mx-auto px-6 lg:px-12 py-16 grid gap-10 md:grid-cols-5">
        <div class="md:col-span-2">
            <a href="{{ route('home') }}" class="flex items-center gap-3 text-white">
                <span class="h-6 w-6 bg-accent"></span>
                <span class="text-lg font-semibold">ZamSmart <span class="text-accent">Payroll</span></span>
            </a>
            <p class="mt-4 mx-auto md:mx-0 max-w-sm leading-relaxed">{{ cms('site.footer_about') }}</p>
            <p class="mt-4 text-sm"><a href="mailto:{{ cms('site.email') }}" class="hover:text-accent transition">{{ cms('site.email') }}</a> · {{ cms('site.phone') }}</p>
            @if($socials->isNotEmpty())
                <div class="mt-5 flex justify-center md:justify-start gap-3">
                    @foreach($socials as $social)
                        <a href="{{ $social['url'] }}" target="_blank" rel="noopener noreferrer" aria-label="{{ $social['label'] }}"
                           class="inline-flex h-9 w-9 items-center justify-center border border-white/15 text-white/70 hover:border-accent hover:text-accent transition">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="{{ $social['path'] }}"/></svg>
                        </a>
                    @endforeach
                </div>
            @endif
        </div>
        <div>
            <p class="text-sm font-semibold uppercase tracking-widest text-white">Product</p>
            <ul class="mt-4 space-y-2">
                @unless(request()->routeIs('features'))<li><a href="{{ route('features') }}" class="hover:text-accent transition">Features</a></li>@endunless
                @unless(request()->routeIs('how-it-works'))<li><a href="{{ route('how-it-works') }}" class="hover:text-accent transition">How it Works</a></li>@endunless
                @unless(request()->routeIs('compliance'))<li><a href="{{ route('compliance') }}" class="hover:text-accent transition">Compliance</a></li>@endunless
                @unless(request()->routeIs('publications.*'))<li><a href="{{ route('publications.index') }}" class="hover:text-accent transition">Publications</a></li>@endunless
                @unless(request()->routeIs('contact.*'))<li><a href="{{ route('contact.show') }}" class="hover:text-accent transition">Contact Us</a></li>@endunless
            </ul>
        </div>
        <div>
            <p class="text-sm font-semibold uppercase tracking-widest text-white">Legal</p>
            <ul class="mt-4 space-y-2">
                @unless(request()->routeIs('legal.terms'))<li><a href="{{ route('legal.terms') }}" class="hover:text-accent transition">Terms & Conditions</a></li>@endunless
                @unless(request()->routeIs('legal.privacy'))<li><a href="{{ route('legal.privacy') }}" class="hover:text-accent transition">Privacy Policy</a></li>@endunless
                @unless(request()->routeIs('legal.data-policy'))<li><a href="{{ route('legal.data-policy') }}" class="hover:text-accent transition">Data & Security Policy</a></li>@endunless
                @unless(request()->routeIs('legal.cookies'))<li><a href="{{ route('legal.cookies') }}" class="hover:text-accent transition">Cookie Policy</a></li>@endunless
                @unless(request()->routeIs('legal.dpa'))<li><a href="{{ route('legal.dpa') }}" class="hover:text-accent transition">Data Processing Agreement</a></li>@endunless
            </ul>
            @unless(request()->routeIs('contributors.*'))
                <div class="mt-4">
                    <a href="{{ route('contributors.index') }}" class="inline-block border border-white/25 px-3.5 py-1.5 text-xs font-semibold uppercase tracking-wider text-white/90 hover:border-accent hover:text-accent transition">
                        Contributors
                    </a>
                </div>
            @endunless
        </div>
        <div>
            <p class="text-sm font-semibold uppercase tracking-widest text-white">Account</p>
            @unless(request()->routeIs('login'))
                <div class="mt-4">
                    <a href="{{ route('login') }}" class="inline-block border border-accent px-6 py-2.5 text-sm font-semibold text-white hover:bg-accent transition">
                        Portal Login
                    </a>
                </div>
            @endunless
        </div>
    </div>
    <div class="relative border-t border-white/10">
        <div class="max-w-7xl mx-auto px-6 lg:px-12 py-6 flex flex-col sm:flex-row items-center justify-between gap-2 text-sm">
            <p>© {{ date('Y') }} ZamSmart Payroll</p>
            <p>{{ cms('site.footer_tagline') }}</p>
        </div>
    </div>
</footer>
