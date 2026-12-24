@php
    $links = [
        ['route' => 'home', 'label' => 'Home'],
        ['route' => 'features', 'label' => 'Features'],
        ['route' => 'how-it-works', 'label' => 'How it Works'],
        ['route' => 'compliance', 'label' => 'Compliance'],
    ];
@endphp
<header class="relative z-20">
    <div class="max-w-7xl mx-auto px-6 lg:px-12 h-24 flex items-center justify-between">
        <a href="{{ route('home') }}" class="flex items-center gap-3 text-xl font-bold tracking-tight">
            <span class="h-7 w-7 bg-accent"></span>
            <span>ZamSmart <span class="text-accent font-semibold">Payroll</span></span>
        </a>
        <nav class="hidden md:flex items-center gap-10 text-[15px] text-white/90">
            @foreach($links as $link)
                <a href="{{ route($link['route']) }}"
                   @if(request()->routeIs($link['route'])) aria-current="page" @endif
                   class="relative transition hover:text-accent {{ request()->routeIs($link['route']) ? 'text-accent after:absolute after:-bottom-2 after:left-0 after:h-0.5 after:w-full after:bg-accent' : '' }}">
                    {{ $link['label'] }}
                </a>
            @endforeach
            <a href="{{ route('login') }}" class="border border-white/70 px-5 py-2 font-semibold hover:bg-white hover:text-navy-900 transition">Sign in</a>
        </nav>
        <details class="md:hidden relative">
            <summary class="cursor-pointer border border-white/70 px-4 py-1.5 text-sm font-semibold">Menu</summary>
            <div class="absolute right-0 mt-3 w-48 bg-white text-navy-900 shadow-xl py-2">
                @foreach($links as $link)
                    <a href="{{ route($link['route']) }}" class="block px-4 py-2 hover:bg-slate-50 {{ request()->routeIs($link['route']) ? 'text-accent font-semibold' : '' }}">{{ $link['label'] }}</a>
                @endforeach
                <a href="{{ route('login') }}" class="block px-4 py-2 font-semibold border-t border-slate-100 mt-1">Sign in</a>
            </div>
        </details>
    </div>
</header>
