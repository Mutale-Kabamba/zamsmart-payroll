<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Super Admin') — ZamSmart Payroll</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Titillium+Web:wght@300;400;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: { sans: ['"Titillium Web"', 'ui-sans-serif', 'system-ui', 'sans-serif'] },
                    colors: {
                        navy: { 700: '#0a3d8f', 800: '#082f70', 900: '#05214f', 950: '#031634' },
                        accent: { DEFAULT: '#4aa8ff', light: '#7cc0ff' },
                    },
                },
            },
        };
    </script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <style>
        .tabular-nums { font-variant-numeric: tabular-nums; }
        [x-cloak] { display: none !important; }
        .clip-shard-b { clip-path: polygon(40% 0, 100% 0, 60% 100%, 0 100%); }
    </style>
</head>
<body class="min-h-screen bg-slate-50 text-slate-800 antialiased font-sans" x-data="{ sidebarOpen: false }" @keydown.escape.window="sidebarOpen = false">
    @php $user = auth()->user(); @endphp

    <div class="min-h-screen flex flex-col md:flex-row">
        {{-- Mobile Top Bar --}}
        <header class="md:hidden sticky top-0 z-30 h-16 bg-navy-900 text-white border-b border-white/10 px-4 relative flex items-center justify-center shadow-md shadow-navy-950/20">
            <a href="{{ route('platform.employers.index') }}" class="flex items-center gap-2.5 font-bold text-lg text-white tracking-tight">
                <span class="inline-block h-6 w-6 bg-accent shrink-0"></span>
                <span>ZamSmart <span class="text-accent font-semibold">Payroll</span></span>
            </a>
            <button type="button" @click="sidebarOpen = true"
                class="absolute left-4 inline-flex items-center justify-center p-2 rounded-lg border border-white/25 text-white hover:bg-white/10"
                aria-label="Open menu">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                </svg>
            </button>
            <a href="{{ route('profile.show') }}" class="absolute right-4" title="My Profile">
                @if($user->avatar_path)
                    <img src="{{ route('profile.avatar') }}?v={{ $user->updated_at?->timestamp }}" alt="{{ $user->name }}" class="h-8 w-8 rounded-full object-cover border border-accent">
                @else
                    <span class="inline-flex h-8 w-8 items-center justify-center rounded-full bg-accent/25 border border-accent/60 text-xs font-bold text-white">{{ $user->initials() }}</span>
                @endif
            </a>
        </header>

        {{-- Mobile Backdrop --}}
        <div x-show="sidebarOpen" x-cloak @click="sidebarOpen = false" class="fixed inset-0 z-40 bg-slate-950/50 backdrop-blur-[1px] md:hidden"></div>

        {{-- Super Admin Fixed Left Sidebar --}}
        <aside :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full md:translate-x-0'"
               class="fixed inset-y-0 left-0 z-50 w-64 shrink-0 bg-gradient-to-b from-navy-950 via-navy-900 to-navy-950 text-white border-r border-white/10 flex flex-col transition-transform duration-200 ease-out md:sticky md:top-0 md:h-screen">

            <div class="px-5 h-16 flex items-center justify-between border-b border-white/10 shrink-0">
                <a href="{{ route('platform.employers.index') }}" class="flex items-center gap-2.5 font-bold text-lg text-white tracking-tight">
                    <span class="inline-block h-6 w-6 bg-accent shrink-0"></span>
                    <span>ZamSmart <span class="text-accent font-semibold">Payroll</span></span>
                </a>
                <button type="button" @click="sidebarOpen = false" class="md:hidden p-1.5 rounded-lg text-white/60 hover:text-white hover:bg-white/10" aria-label="Close menu">✕</button>
            </div>

            <div class="px-5 py-3 border-b border-white/10 bg-white/[0.03]">
                <span class="inline-block border border-accent/60 px-2 py-0.5 text-[10px] font-bold uppercase tracking-widest text-accent-light">Super Admin Console</span>
            </div>

            <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-1 text-sm">
                <div class="px-3 pb-1.5 text-[10px] font-bold uppercase tracking-widest text-white/40">Platform</div>
                @php
                    $empActive = request()->routeIs('platform.employers.*');
                    $rulesActive = request()->routeIs('platform.statutory-rules.*');
                    $pubActive = request()->routeIs('platform.publications.*');
                    $profActive = request()->routeIs('profile.*');
                @endphp
                <a href="{{ route('platform.employers.index') }}"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-lg transition {{ $empActive ? 'bg-white/15 text-white font-semibold border-l-2 border-accent' : 'text-white/75 hover:bg-white/10 hover:text-white' }}">
                    <svg class="w-4 h-4 shrink-0 {{ $empActive ? 'text-accent' : 'text-white/50' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                    </svg>
                    <span>Employers</span>
                </a>
                <a href="{{ route('platform.statutory-rules.index') }}"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-lg transition {{ $rulesActive ? 'bg-white/15 text-white font-semibold border-l-2 border-accent' : 'text-white/75 hover:bg-white/10 hover:text-white' }}">
                    <svg class="w-4 h-4 shrink-0 {{ $rulesActive ? 'text-accent' : 'text-white/50' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                    </svg>
                    <span>Statutory Rules</span>
                </a>
                <a href="{{ route('platform.publications.index') }}"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-lg transition {{ $pubActive ? 'bg-white/15 text-white font-semibold border-l-2 border-accent' : 'text-white/75 hover:bg-white/10 hover:text-white' }}">
                    <svg class="w-4 h-4 shrink-0 {{ $pubActive ? 'text-accent' : 'text-white/50' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2m-4-3H9M7 16h6M7 8h6v4H7V8z"/>
                    </svg>
                    <span>Publications</span>
                </a>

                <div class="pt-4 px-3 pb-1.5 text-[10px] font-bold uppercase tracking-widest text-white/40">Account</div>
                <a href="{{ route('profile.show') }}"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-lg transition {{ $profActive ? 'bg-white/15 text-white font-semibold border-l-2 border-accent' : 'text-white/75 hover:bg-white/10 hover:text-white' }}">
                    <svg class="w-4 h-4 shrink-0 {{ $profActive ? 'text-accent' : 'text-white/50' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                    </svg>
                    <span>My Profile</span>
                </a>
            </nav>

            <div class="p-4 border-t border-white/10 bg-navy-950/60 shrink-0 space-y-3">
                <a href="{{ route('profile.show') }}" class="flex items-center gap-3 p-2 rounded-xl hover:bg-white/10 transition">
                    @if($user->avatar_path)
                        <img src="{{ route('profile.avatar') }}?v={{ $user->updated_at?->timestamp }}" alt="{{ $user->name }}" class="h-9 w-9 rounded-full object-cover border border-accent shrink-0">
                    @else
                        <span class="inline-flex h-9 w-9 items-center justify-center rounded-full bg-accent/25 border border-accent/60 text-xs font-bold text-white shrink-0">{{ $user->initials() }}</span>
                    @endif
                    <div class="min-w-0 flex-1">
                        <div class="text-sm font-semibold text-white truncate leading-tight">{{ $user->name }}</div>
                        <div class="text-[11px] text-accent-light uppercase tracking-wider truncate">Super Admin</div>
                    </div>
                </a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="w-full px-3 py-2 rounded-lg border border-white/20 text-white/85 hover:bg-white hover:text-navy-900 text-xs font-semibold transition">
                        Sign out
                    </button>
                </form>
            </div>
        </aside>

        {{-- Right Content Column --}}
        <div class="flex-1 flex flex-col min-w-0">
            <main class="max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 flex-1">
                @if(session('success'))
                    <div class="mb-6 border-l-4 border-emerald-500 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">{{ session('success') }}</div>
                @endif
                @if($errors->any())
                    <div class="mb-6 border-l-4 border-rose-500 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                        <ul class="list-disc pl-5 space-y-1">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                    </div>
                @endif

                @yield('content')
            </main>

            <footer class="border-t border-slate-200 bg-white py-4 px-4 text-center text-xs text-slate-500">
                ZamSmart Super Admin · Employer registration &amp; verification only — employer payroll data is not accessible from this console.
            </footer>
        </div>
    </div>
</body>
</html>
