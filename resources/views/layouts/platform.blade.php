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
<body class="min-h-screen bg-slate-50 text-slate-800 antialiased font-sans flex flex-col">
    <header class="relative overflow-hidden bg-gradient-to-r from-navy-950 via-navy-900 to-navy-700 text-white">
        <div class="pointer-events-none absolute right-[20%] top-0 h-full w-40 bg-gradient-to-b from-accent/25 to-transparent clip-shard-b"></div>
        <div class="relative max-w-7xl mx-auto px-6 h-16 flex items-center justify-between gap-6">
            <div class="flex items-center gap-8">
                <a href="{{ route('platform.employers.index') }}" class="flex items-center gap-3 font-bold tracking-tight">
                    <span class="h-6 w-6 bg-accent"></span>
                    <span>ZamSmart <span class="text-accent font-semibold">Payroll</span></span>
                    <span class="hidden sm:inline border border-accent/60 px-2 py-0.5 text-[11px] font-semibold uppercase tracking-widest text-accent-light">Super Admin</span>
                </a>
                <nav class="hidden md:flex items-center gap-6 text-sm">
                    <a href="{{ route('platform.employers.index') }}" class="{{ request()->routeIs('platform.employers.*') ? 'text-accent' : 'text-white/80 hover:text-white' }}">Employers</a>
                    <a href="{{ route('platform.statutory-rules.index') }}" class="{{ request()->routeIs('platform.statutory-rules.*') ? 'text-accent' : 'text-white/80 hover:text-white' }}">Statutory Rules</a>
                </nav>
            </div>
            <div class="flex items-center gap-4 text-sm">
                <span class="hidden sm:block text-white/70">{{ auth()->user()->name }}</span>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="border border-white/60 px-3 py-1.5 font-semibold hover:bg-white hover:text-navy-900 transition">Sign out</button>
                </form>
            </div>
        </div>
    </header>

    <main class="max-w-7xl w-full mx-auto px-6 py-8 flex-1">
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

    <footer class="border-t border-slate-200 bg-white py-4 text-center text-xs text-slate-500">
        ZamSmart Super Admin · Employer registration &amp; verification only — employer payroll data is not accessible from this console.
    </footer>
</body>
</html>
