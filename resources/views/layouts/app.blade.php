<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'ZamSmart Payroll')</title>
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
                        teal: {
                            50: '#eff7ff',
                            100: '#dbeeff',
                            200: '#bfe0ff',
                            300: '#7cc0ff',
                            400: '#4aa8ff',
                            500: '#1d7be0',
                            600: '#0a3d8f',
                            700: '#082f70',
                            800: '#05214f',
                            900: '#031634',
                        },
                    },
                },
            },
        };
    </script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <style>
        body { font-family: "Titillium Web", ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; }
        .tabular-nums { font-variant-numeric: tabular-nums; }
        [x-cloak] { display: none !important; }
        @media (prefers-reduced-motion: no-preference) {
            a, button {
                transition: transform 160ms cubic-bezier(0.22, 1, 0.36, 1),
                            background-color 180ms ease,
                            border-color 180ms ease,
                            color 180ms ease,
                            box-shadow 200ms ease,
                            opacity 180ms ease;
            }
            /* Subtle lift & tactile press for buttons and pill actions */
            main button:not(:disabled):hover,
            main a[class*="px-"][class*="py-"]:hover,
            nav button:hover {
                transform: translateY(-1px);
                box-shadow: 0 6px 14px -4px rgba(5, 33, 79, 0.22);
            }
            main button:not(:disabled):active,
            main a[class*="px-"][class*="py-"]:active,
            nav button:active {
                transform: translateY(0) scale(0.98);
            }
            /* Smooth elevation on KPI cards and interactive cards */
            main .grid > .rounded-xl,
            main .grid > a.rounded-xl {
                transition: transform 220ms cubic-bezier(0.22, 1, 0.36, 1),
                            box-shadow 220ms ease,
                            border-color 200ms ease;
            }
            main .grid > .rounded-xl:hover,
            main .grid > a.rounded-xl:hover {
                transform: translateY(-3px);
                box-shadow: 0 12px 24px -8px rgba(5, 33, 79, 0.14);
                border-color: #7cc0ff;
            }
            /* Smooth row highlight in tables */
            main tbody tr {
                transition: background-color 150ms ease;
            }
        }
        @media (max-width: 767px) {
            main,
            main h1, main h2, main h3, main p, main label,
            main .text-left, main .text-right {
                text-align: center !important;
            }
            main .justify-between,
            main .justify-end,
            main .justify-start {
                justify-content: center !important;
            }
            main .items-start,
            main .items-end {
                align-items: center !important;
            }
            main input:not([type="checkbox"]):not([type="radio"]):not([type="file"]),
            main select,
            main textarea {
                text-align: center;
                text-align-last: center;
            }
            main table th,
            main table td {
                text-align: center !important;
            }
            main ul.list-disc {
                list-style-position: inside;
                padding-left: 0 !important;
            }
        }
    </style>
</head>
<body class="bg-slate-50 text-slate-900 min-h-screen flex flex-col font-sans antialiased">
    <nav class="bg-navy-900 text-white border-b border-white/10 sticky top-0 z-30 shadow-md shadow-navy-950/20" x-data="{ mobileOpen: false }" @click.outside="mobileOpen = false" @keydown.escape.window="mobileOpen = false">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 relative flex items-center justify-center md:justify-between">
            <div class="flex items-center gap-8">
                <a href="{{ auth()->user()->isAdmin() ? route('dashboard') : route('portal.index') }}" class="flex items-center gap-2.5 font-bold text-lg text-white tracking-tight">
                    <span class="inline-block h-6 w-6 bg-accent shrink-0"></span>
                    <span>ZamSmart <span class="text-accent font-semibold">Payroll</span></span>
                </a>

                @if(auth()->user()->isAdmin())
                    <div class="hidden md:flex items-center gap-1 text-sm font-medium">
                        <a href="{{ route('dashboard') }}" class="px-3 py-2 rounded-lg {{ request()->routeIs('dashboard') ? 'bg-white/15 text-accent-light font-semibold' : 'text-white/80 hover:bg-white/10 hover:text-white' }}">Dashboard</a>
                        <a href="{{ route('employees.index') }}" class="px-3 py-2 rounded-lg {{ request()->routeIs('employees.*') ? 'bg-white/15 text-accent-light font-semibold' : 'text-white/80 hover:bg-white/10 hover:text-white' }}">Employees</a>
                        <a href="{{ route('documents.index') }}" class="px-3 py-2 rounded-lg {{ request()->routeIs('documents.*') ? 'bg-white/15 text-accent-light font-semibold' : 'text-white/80 hover:bg-white/10 hover:text-white' }}">Documents</a>
                        <a href="{{ route('payroll.index') }}" class="px-3 py-2 rounded-lg {{ request()->routeIs('payroll.*') ? 'bg-white/15 text-accent-light font-semibold' : 'text-white/80 hover:bg-white/10 hover:text-white' }}">Payroll Runs</a>
                        <a href="{{ route('leave.index') }}" class="px-3 py-2 rounded-lg {{ request()->routeIs('leave.*') ? 'bg-white/15 text-accent-light font-semibold' : 'text-white/80 hover:bg-white/10 hover:text-white' }}">Leave</a>
                        <a href="{{ route('settings.index') }}" class="px-3 py-2 rounded-lg {{ request()->routeIs('settings.*') ? 'bg-white/15 text-accent-light font-semibold' : 'text-white/80 hover:bg-white/10 hover:text-white' }}">Statutory & Settings</a>
                    </div>
                @else
                    <div class="hidden md:flex items-center gap-1 text-sm font-medium">
                        <a href="{{ route('portal.index') }}" class="px-3 py-2 rounded-lg bg-white/15 text-accent-light font-semibold">My Self-Service Portal</a>
                    </div>
                @endif
            </div>

            <div class="flex items-center gap-3 text-sm absolute right-4 md:static">
                <div class="text-right hidden md:block">
                    <div class="font-semibold text-white leading-tight">{{ auth()->user()->name }}</div>
                    <div class="text-[11px] text-accent-light uppercase tracking-wider">{{ auth()->user()->role }}</div>
                </div>
                <form method="POST" action="{{ route('logout') }}" class="hidden md:block">
                    @csrf
                    <button type="submit" class="px-3.5 py-1.5 rounded-lg border border-white/30 text-white/90 hover:bg-white hover:text-navy-900 font-semibold">Sign out</button>
                </form>
                <button type="button" @click="mobileOpen = !mobileOpen"
                    class="md:hidden inline-flex items-center justify-center p-2 rounded-lg border border-white/30 text-white hover:bg-white/10"
                    aria-label="Toggle menu">
                    <svg x-show="!mobileOpen" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                    <svg x-show="mobileOpen" x-cloak class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>
        </div>

        {{-- Centered Mobile Navigation Drawer --}}
        <div x-show="mobileOpen" x-cloak x-transition class="md:hidden border-t border-white/10 bg-navy-950 px-4 py-4 text-center space-y-1.5">
            @if(auth()->user()->isAdmin())
                <a href="{{ route('dashboard') }}" class="block px-3 py-2 rounded-lg text-sm font-medium {{ request()->routeIs('dashboard') ? 'bg-white/15 text-accent-light font-semibold' : 'text-white/80 hover:bg-white/10' }}">Dashboard</a>
                <a href="{{ route('employees.index') }}" class="block px-3 py-2 rounded-lg text-sm font-medium {{ request()->routeIs('employees.*') ? 'bg-white/15 text-accent-light font-semibold' : 'text-white/80 hover:bg-white/10' }}">Employees</a>
                <a href="{{ route('documents.index') }}" class="block px-3 py-2 rounded-lg text-sm font-medium {{ request()->routeIs('documents.*') ? 'bg-white/15 text-accent-light font-semibold' : 'text-white/80 hover:bg-white/10' }}">Documents</a>
                <a href="{{ route('payroll.index') }}" class="block px-3 py-2 rounded-lg text-sm font-medium {{ request()->routeIs('payroll.*') ? 'bg-white/15 text-accent-light font-semibold' : 'text-white/80 hover:bg-white/10' }}">Payroll Runs</a>
                <a href="{{ route('leave.index') }}" class="block px-3 py-2 rounded-lg text-sm font-medium {{ request()->routeIs('leave.*') ? 'bg-white/15 text-accent-light font-semibold' : 'text-white/80 hover:bg-white/10' }}">Leave</a>
                <a href="{{ route('settings.index') }}" class="block px-3 py-2 rounded-lg text-sm font-medium {{ request()->routeIs('settings.*') ? 'bg-white/15 text-accent-light font-semibold' : 'text-white/80 hover:bg-white/10' }}">Statutory & Settings</a>
            @else
                <a href="{{ route('portal.index') }}" class="block px-3 py-2 rounded-lg text-sm font-semibold bg-white/15 text-accent-light">My Self-Service Portal</a>
            @endif
            <div class="pt-3 mt-2 border-t border-white/10 flex flex-col items-center gap-2">
                <div class="text-xs text-white/60">{{ auth()->user()->name }} ({{ strtoupper(auth()->user()->role) }})</div>
                <form method="POST" action="{{ route('logout') }}" class="w-full max-w-xs">
                    @csrf
                    <button type="submit" class="w-full px-3 py-2 rounded-lg border border-white/30 text-white hover:bg-white hover:text-navy-900 text-sm font-semibold">Sign out</button>
                </form>
            </div>
        </div>
    </nav>

    <main class="max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 flex-1">
        @if(session('success'))
            <div class="mb-6 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 text-sm font-medium text-center sm:text-left">
                {{ session('success') }}
            </div>
        @endif

        @if($errors->any())
            <div class="mb-6 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 text-sm text-center sm:text-left">
                <ul class="list-disc pl-5 space-y-1 inline-block text-left">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>

    <footer class="border-t border-slate-200 bg-white py-4 px-4 text-center text-xs text-slate-500">
        <div>ZamSmart Payroll & Payslip System • Zambia Employment Code Act No. 3 of 2019 • ZRA PAYE • NAPSA • NHIMA</div>
        <div class="mt-1.5 space-x-3">
            <a href="{{ route('legal.terms') }}" class="hover:text-teal-700 hover:underline">Terms & Conditions</a>
            <span>·</span>
            <a href="{{ route('legal.privacy') }}" class="hover:text-teal-700 hover:underline">Privacy Policy</a>
            <span>·</span>
            <a href="{{ route('legal.data-policy') }}" class="hover:text-teal-700 hover:underline">Data Policy</a>
            <span>·</span>
            <a href="{{ route('legal.cookies') }}" class="hover:text-teal-700 hover:underline">Cookies</a>
            <span>·</span>
            <a href="{{ route('legal.dpa') }}" class="hover:text-teal-700 hover:underline">DPA</a>
        </div>
    </footer>
</body>
</html>
