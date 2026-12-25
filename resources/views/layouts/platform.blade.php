<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow, noarchive">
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
        .card { background: #fff; border: 1px solid rgb(226 232 240); border-radius: .75rem; }
        .field { width: 100%; border: 1px solid rgb(203 213 225); border-radius: .5rem; padding: .6rem .85rem; background: #fff; transition: border-color .15s, box-shadow .15s; }
        .field:focus { outline: none; border-color: #4aa8ff; box-shadow: 0 0 0 4px rgb(74 168 255 / .15); }
        .btn { display: inline-flex; align-items: center; justify-content: center; gap: .4rem; border-radius: .5rem; padding: .6rem 1.1rem; font-weight: 600; font-size: .875rem; transition: all .15s; }
        .btn-primary { background: #05214f; color: #fff; } .btn-primary:hover { background: #0a3d8f; }
        .btn-accent { background: #4aa8ff; color: #fff; } .btn-accent:hover { background: #7cc0ff; }
        .btn-ghost { border: 1px solid rgb(203 213 225); color: rgb(51 65 85); background: #fff; } .btn-ghost:hover { border-color: #4aa8ff; color: #05214f; }
        .btn-danger { border: 1px solid rgb(254 205 211); color: rgb(190 18 60); background: #fff; } .btn-danger:hover { background: rgb(255 241 242); }
    </style>
</head>
<body class="min-h-screen bg-slate-50 text-slate-800 antialiased font-sans" x-data="{ sidebarOpen: false }" @keydown.escape.window="sidebarOpen = false">
    @php $user = auth()->user(); @endphp

    <div class="min-h-screen flex flex-col md:flex-row">
        {{-- Mobile Top Bar --}}
        <header class="md:hidden sticky top-0 z-30 h-16 bg-navy-900 text-white border-b border-white/10 px-4 relative flex items-center justify-center shadow-md shadow-navy-950/20">
            <a href="{{ route('platform.dashboard') }}" class="flex items-center gap-2.5 font-bold text-lg text-white tracking-tight">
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
                <a href="{{ route('platform.dashboard') }}" class="flex items-center gap-2.5 font-bold text-lg text-white tracking-tight">
                    <span class="inline-block h-6 w-6 bg-accent shrink-0"></span>
                    <span>ZamSmart <span class="text-accent font-semibold">Payroll</span></span>
                </a>
                <button type="button" @click="sidebarOpen = false" class="md:hidden p-1.5 rounded-lg text-white/60 hover:text-white hover:bg-white/10" aria-label="Close menu">✕</button>
            </div>

            <div class="px-5 py-3 border-b border-white/10 bg-white/[0.03]">
                <span class="inline-block border border-accent/60 px-2 py-0.5 text-[10px] font-bold uppercase tracking-widest text-accent-light">Super Admin Console</span>
            </div>

            @php
                $badges = [
                    'employers' => \App\Models\CompanyProfile::where('status', 'pending')->count(),
                    'inquiries' => \App\Models\Inquiry::where('status', 'new')->count(),
                ];
                $icon = [
                    'overview' => 'M4 5a1 1 0 011-1h5a1 1 0 011 1v6a1 1 0 01-1 1H5a1 1 0 01-1-1V5zm9 0a1 1 0 011-1h5a1 1 0 011 1v3a1 1 0 01-1 1h-5a1 1 0 01-1-1V5zM4 16a1 1 0 011-1h5a1 1 0 011 1v3a1 1 0 01-1 1H5a1 1 0 01-1-1v-3zm9-4a1 1 0 011-1h5a1 1 0 011 1v7a1 1 0 01-1 1h-5a1 1 0 01-1-1v-7z',
                    'employers' => 'M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4',
                    'rules' => 'M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z',
                    'pages' => 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z',
                    'publications' => 'M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2m-4-3H9M7 16h6M7 8h6v4H7V8z',
                    'faqs' => 'M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
                    'legal' => 'M3 6l3 1m0 0l-3 9a5.002 5.002 0 006.001 0M6 7l3 9M6 7l6-2m6 2l3-1m-3 1l-3 9a5.002 5.002 0 006.001 0M18 7l3 9m-3-9l-6-2m0-2v2m0 16V5m0 16H9m3 0h3',
                    'inquiries' => 'M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4',
                    'settings' => 'M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065zM15 12a3 3 0 11-6 0 3 3 0 016 0z',
                    'activity' => 'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z',
                    'profile' => 'M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z',
                ];
                $menu = [
                    null => [
                        ['Overview', 'platform.dashboard', 'platform.dashboard', 'overview'],
                    ],
                    'Platform' => [
                        ['Employers', 'platform.employers.index', 'platform.employers.*', 'employers', $badges['employers']],
                        ['Statutory Rules', 'platform.statutory-rules.index', 'platform.statutory-rules.*', 'rules'],
                        ['Billing', 'platform.billing.index', 'platform.billing.*', 'rules'],
                    ],
                    'Website' => [
                        ['Pages', 'platform.pages.index', 'platform.pages.*', 'pages'],
                        ['Publications', 'platform.publications.index', 'platform.publications.*', 'publications'],
                        ['FAQs', 'platform.faqs.index', 'platform.faqs.*', 'faqs'],
                        ['Legal pages', 'platform.legal.index', 'platform.legal.*', 'legal'],
                        ['Enquiries', 'platform.inquiries.index', 'platform.inquiries.*', 'inquiries', $badges['inquiries']],
                        ['Site settings', 'platform.settings.edit', 'platform.settings.*', 'settings'],
                    ],
                    'Account' => [
                        ['Activity log', 'platform.activity', 'platform.activity', 'activity'],
                        ['My Profile', 'profile.show', 'profile.*', 'profile'],
                    ],
                ];
            @endphp
            <nav class="flex-1 overflow-y-auto px-3 py-4 text-sm">
                @foreach($menu as $section => $items)
                    @if($section)<div class="pt-5 px-3 pb-1.5 text-[10px] font-bold uppercase tracking-widest text-white/40">{{ $section }}</div>@endif
                    <div class="space-y-0.5">
                        @foreach($items as $item)
                            @php
                                [$label, $route, $pattern, $ico] = $item;
                                $active = request()->routeIs($pattern);
                                $badge = $item[4] ?? 0;
                            @endphp
                            <a href="{{ route($route) }}" @if($active) aria-current="page" @endif
                               class="flex items-center gap-3 px-3 py-2 rounded-lg transition {{ $active ? 'bg-white/15 text-white font-semibold' : 'text-white/70 hover:bg-white/10 hover:text-white' }}">
                                <svg class="w-4 h-4 shrink-0 {{ $active ? 'text-accent' : 'text-white/45' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="{{ $icon[$ico] }}"/>
                                </svg>
                                <span class="flex-1">{{ $label }}</span>
                                @if($badge)<span class="min-w-[1.25rem] rounded-full bg-accent px-1.5 text-center text-[11px] font-bold leading-5 text-navy-950">{{ $badge }}</span>@endif
                            </a>
                        @endforeach
                    </div>
                @endforeach

                <a href="{{ route('home') }}" target="_blank" class="mt-6 mx-3 flex items-center justify-between rounded-lg border border-white/15 px-3 py-2 text-xs font-semibold text-white/70 hover:border-accent hover:text-white transition">
                    View public website <span aria-hidden="true">↗</span>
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
                ZamSmart Super Admin · Employer verification and the public website — employer payroll data is never accessible from this console.
            </footer>
        </div>
    </div>
</body>
</html>
