<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'ZamSmart Payroll')</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <style>
        body { font-family: ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; }
        .tabular-nums { font-variant-numeric: tabular-nums; }
        [x-cloak] { display: none !important; }
    </style>
</head>
<body class="bg-slate-50 text-slate-900 min-h-screen flex flex-col">
    <nav class="bg-white border-b border-slate-200 sticky top-0 z-30">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between">
            <div class="flex items-center gap-8">
                <a href="{{ auth()->user()->isAdmin() ? route('dashboard') : route('portal.index') }}" class="flex items-center gap-2 font-bold text-lg text-teal-700 tracking-tight">
                    <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-teal-600 text-white text-sm font-extrabold">ZP</span>
                    <span>ZamSmart Payroll</span>
                </a>

                @if(auth()->user()->isAdmin())
                    <div class="hidden md:flex items-center gap-1 text-sm font-medium">
                        <a href="{{ route('dashboard') }}" class="px-3 py-2 rounded-lg {{ request()->routeIs('dashboard') ? 'bg-teal-50 text-teal-700' : 'text-slate-600 hover:bg-slate-100' }}">Dashboard</a>
                        <a href="{{ route('employees.index') }}" class="px-3 py-2 rounded-lg {{ request()->routeIs('employees.*') ? 'bg-teal-50 text-teal-700' : 'text-slate-600 hover:bg-slate-100' }}">Employees</a>
                        <a href="{{ route('documents.index') }}" class="px-3 py-2 rounded-lg {{ request()->routeIs('documents.*') ? 'bg-teal-50 text-teal-700' : 'text-slate-600 hover:bg-slate-100' }}">Documents</a>
                        <a href="{{ route('payroll.index') }}" class="px-3 py-2 rounded-lg {{ request()->routeIs('payroll.*') ? 'bg-teal-50 text-teal-700' : 'text-slate-600 hover:bg-slate-100' }}">Payroll Runs</a>
                        <a href="{{ route('leave.index') }}" class="px-3 py-2 rounded-lg {{ request()->routeIs('leave.*') ? 'bg-teal-50 text-teal-700' : 'text-slate-600 hover:bg-slate-100' }}">Leave</a>
                        <a href="{{ route('settings.index') }}" class="px-3 py-2 rounded-lg {{ request()->routeIs('settings.*') ? 'bg-teal-50 text-teal-700' : 'text-slate-600 hover:bg-slate-100' }}">Statutory & Settings</a>
                    </div>
                @else
                    <div class="hidden md:flex items-center gap-1 text-sm font-medium">
                        <a href="{{ route('portal.index') }}" class="px-3 py-2 rounded-lg bg-teal-50 text-teal-700">My Self-Service Portal</a>
                    </div>
                @endif
            </div>

            <div class="flex items-center gap-4 text-sm">
                <div class="text-right hidden sm:block">
                    <div class="font-medium text-slate-800">{{ auth()->user()->name }}</div>
                    <div class="text-xs text-slate-500 uppercase tracking-wide">{{ auth()->user()->role }}</div>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="px-3 py-1.5 rounded-lg border border-slate-200 text-slate-600 hover:bg-slate-100 font-medium">Sign out</button>
                </form>
            </div>
        </div>
    </nav>

    <main class="max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-8 flex-1">
        @if(session('success'))
            <div class="mb-6 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 text-sm font-medium">
                {{ session('success') }}
            </div>
        @endif

        @if($errors->any())
            <div class="mb-6 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 text-sm">
                <ul class="list-disc pl-5 space-y-1">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>

    <footer class="border-t border-slate-200 bg-white py-4 text-center text-xs text-slate-500">
        ZamSmart Payroll & Payslip System • Zambia Employment Code Act No. 3 of 2019 • ZRA PAYE • NAPSA • NHIMA
    </footer>
</body>
</html>
