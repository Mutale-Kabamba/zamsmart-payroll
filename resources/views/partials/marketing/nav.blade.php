@php
    $links = [
        ['route' => 'home', 'label' => 'Home'],
        ['route' => 'features', 'label' => 'Features'],
        ['route' => 'pricing', 'label' => 'Pricing'],
        ['route' => 'how-it-works', 'label' => 'How it Works'],
        ['route' => 'compliance', 'label' => 'Compliance'],
        ['route' => 'publications.index', 'label' => 'Publications', 'active' => 'publications.*'],
        ['route' => 'contact.show', 'label' => 'Contact'],
    ];
@endphp
<header data-marketing-nav class="fixed top-0 inset-x-0 z-40 transition-all duration-300 ease-out will-change-transform bg-navy-950">
    <div class="max-w-7xl mx-auto px-6 lg:px-12 h-24 flex items-center justify-between gap-4">
        <a href="{{ route('home') }}" class="flex items-center gap-3 text-xl font-bold tracking-tight shrink-0 text-white">
            <span class="h-7 w-7 bg-accent shrink-0"></span>
            <span>ZamSmart <span class="text-accent font-semibold">Payroll</span></span>
        </a>
        <nav class="hidden md:flex items-center gap-10 text-[15px] text-white/90">
            @foreach($links as $link)
                <a href="{{ route($link['route']) }}"
                   @if(request()->routeIs($link['active'] ?? $link['route'])) aria-current="page" @endif
                   class="relative transition hover:text-accent {{ request()->routeIs($link['active'] ?? $link['route']) ? 'text-accent after:absolute after:-bottom-2 after:left-0 after:h-0.5 after:w-full after:bg-accent' : '' }}">
                    {{ $link['label'] }}
                </a>
            @endforeach
            <a href="{{ route('login') }}" class="border border-white/70 px-5 py-2 font-semibold hover:bg-white hover:text-navy-900 transition">Sign in</a>
        </nav>
        <details class="md:hidden relative" data-mobile-menu>
            <summary class="cursor-pointer border border-white/70 px-4 py-1.5 text-sm font-semibold">Menu</summary>
            <div class="keep-right absolute right-0 mt-3 w-48 bg-white text-navy-900 shadow-xl py-2 text-right">
                @foreach($links as $link)
                    <a href="{{ route($link['route']) }}" class="block px-4 py-2 hover:bg-slate-50 {{ request()->routeIs($link['active'] ?? $link['route']) ? 'text-accent font-semibold' : '' }}">{{ $link['label'] }}</a>
                @endforeach
                <a href="{{ route('login') }}" class="block px-4 py-2 font-semibold border-t border-slate-100 mt-1">Sign in</a>
            </div>
        </details>
    </div>
</header>
<div class="h-24 bg-navy-950" aria-hidden="true"></div>
<div id="content" tabindex="-1" class="outline-none"></div>
@once
@push('scripts')
<script>
    document.addEventListener('click', function (e) {
        document.querySelectorAll('details[data-mobile-menu][open]').forEach(function (menu) {
            if (!menu.contains(e.target)) {
                menu.removeAttribute('open');
            }
        });
    });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            document.querySelectorAll('details[data-mobile-menu][open]').forEach(function (menu) {
                menu.removeAttribute('open');
            });
        }
    });

    // Auto-hide top nav while scrolling; smoothly reveal once scrolling stops.
    (function () {
        const nav = document.querySelector('[data-marketing-nav]');
        if (!nav) return;

        let scrollTimer = null;
        window.addEventListener('scroll', function () {
            const mobileOpen = nav.querySelector('details[data-mobile-menu][open]');
            const y = window.scrollY || window.pageYOffset || 0;

            if (mobileOpen || y <= 80) {
                nav.style.transform = 'translateY(0)';
                nav.classList.remove('shadow-lg');
                clearTimeout(scrollTimer);
                return;
            }

            nav.classList.add('shadow-lg');
            nav.style.transform = 'translateY(-100%)';
            clearTimeout(scrollTimer);
            scrollTimer = setTimeout(function () {
                nav.style.transform = 'translateY(0)';
            }, 220);
        }, { passive: true });
    })();
</script>
@endpush
@endonce
