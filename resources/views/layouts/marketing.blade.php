<!DOCTYPE html>
<html lang="en" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'ZamSmart Payroll — Zambia-Compliant Payroll & Payslips')</title>
    <meta name="description" content="@yield('description', 'Run accurate, Zambia-compliant payroll in minutes. PAYE, NAPSA and NHIMA calculated automatically, payslips delivered by email or WhatsApp.')">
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
        .clip-panel  { clip-path: polygon(30% 0, 100% 0, 100% 100%, 0 78%); }
        .clip-edge   { clip-path: polygon(27% 0, 31% 0, 3% 79%, 0 78%); }
        .clip-shard-a { clip-path: polygon(0 0, 100% 0, 0 100%); }
        .clip-shard-b { clip-path: polygon(40% 0, 100% 0, 60% 100%, 0 100%); }
        .slide { transition: opacity .6s ease, transform .6s ease; }
        .slide[aria-hidden="true"] { opacity: 0; transform: translateY(12px); pointer-events: none; }
        details > summary { list-style: none; }
        details > summary::-webkit-details-marker { display: none; }
        details[open] .faq-icon { transform: rotate(45deg); }
    </style>
</head>
<body class="bg-white text-slate-800 antialiased font-sans">

    @yield('content')

    @include('partials.marketing.footer')

    @stack('scripts')
</body>
</html>
