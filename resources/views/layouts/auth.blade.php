{{--
    Split-screen layout matching the sign-in page: navy brand panel + white content.
    Sections: title, panel-title, panel-subtitle, panel-body, content
--}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow, noarchive">
    <title>@yield('title') — ZamSmart Payroll</title>
    <link rel="manifest" href="/manifest.webmanifest">
    <meta name="theme-color" content="#05214f">
    <link rel="icon" href="/favicon.ico" sizes="any">
    <link rel="icon" type="image/png" sizes="192x192" href="/icons/icon-192.png">
    <link rel="apple-touch-icon" href="/icons/apple-touch-icon.png">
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
    <style>
        .tabular-nums { font-variant-numeric: tabular-nums; }
        .clip-shard-a { clip-path: polygon(0 0, 100% 0, 0 100%); }
        .clip-shard-b { clip-path: polygon(40% 0, 100% 0, 60% 100%, 0 100%); }
        .clip-edge-r  { clip-path: polygon(88% 0, 100% 0, 100% 100%, 70% 100%); }
    </style>
</head>
<body class="min-h-screen bg-white text-slate-800 antialiased font-sans lg:overflow-hidden">
<div class="min-h-screen lg:h-screen lg:overflow-hidden grid lg:grid-cols-[0.9fr_1.1fr]">
    <aside class="relative overflow-hidden bg-gradient-to-br from-navy-900 via-navy-700 to-navy-950 text-white lg:h-screen">
        <div class="pointer-events-none absolute -left-24 top-0 h-80 w-80 bg-white/5 clip-shard-a"></div>
        <div class="pointer-events-none absolute left-[45%] top-0 h-full w-48 bg-gradient-to-b from-accent/25 to-transparent clip-shard-b"></div>
        <div class="pointer-events-none absolute inset-0 hidden lg:block bg-gradient-to-b from-accent-light/70 via-accent/50 to-accent/10 clip-edge-r opacity-60"></div>

        <div class="relative flex h-full flex-col px-6 py-8 sm:px-12 lg:h-screen lg:px-14 lg:py-12">
            <a href="{{ route('home') }}" class="flex items-center gap-3 text-xl font-bold tracking-tight">
                <span class="h-7 w-7 bg-accent"></span>
                <span>ZamSmart <span class="text-accent font-semibold">Payroll</span></span>
            </a>
            <div class="hidden lg:block my-auto py-12 max-w-md">
                <h1 class="text-5xl font-bold leading-[1.05] tracking-tight">@yield('panel-title')</h1>
                <p class="mt-1 text-4xl font-light text-accent leading-tight">@yield('panel-subtitle')</p>
                <div class="mt-8 text-white/80 leading-relaxed">@yield('panel-body')</div>
            </div>
            <p class="hidden lg:block text-sm text-white/50">ZRA PAYE · NAPSA · NHIMA · Employment Code Act No. 3 of 2019</p>
        </div>
    </aside>

    <main class="flex justify-center px-6 py-12 sm:px-12 lg:h-screen lg:overflow-y-auto">
        <div class="w-full max-w-xl h-fit">
            @if(session('success'))
                <div class="mb-6 border-l-4 border-emerald-500 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">{{ session('success') }}</div>
            @endif
            @yield('content')
        </div>
    </main>
</div>
<script>
    // Signed out (or about to sign in): remove any portal pages and payslips kept for offline use on this device.
    if ('caches' in window) {
        caches.keys().then((keys) => keys.filter((k) => k.startsWith('zs-private')).forEach((k) => caches.delete(k)));
    }
</script>
@include('partials._password-toggle')
</body>
</html>
