<!DOCTYPE html>
<html lang="en-ZM" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', cms('home.meta_title'))</title>
    <meta name="description" content="@yield('description', cms('home.meta_description'))">
    @include('partials.marketing.seo-head')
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
        .faq-icon { transition: transform 220ms cubic-bezier(0.22, 1, 0.36, 1); }

        @keyframes menuDrop {
            from { opacity: 0; transform: translateY(-6px) scale(0.98); }
            to   { opacity: 1; transform: translateY(0) scale(1); }
        }
        details[data-mobile-menu][open] > div {
            animation: menuDrop 180ms cubic-bezier(0.22, 1, 0.36, 1) forwards;
            transform-origin: top right;
        }

        @media (prefers-reduced-motion: no-preference) {
            a, button, summary {
                transition: transform 180ms cubic-bezier(0.22, 1, 0.36, 1),
                            background-color 200ms ease,
                            border-color 200ms ease,
                            color 200ms ease,
                            box-shadow 220ms ease;
            }
            /* Lift & tactile press on CTA / bordered buttons */
            a[class*="px-"][class*="py-"]:hover,
            button[class*="px-"][class*="py-"]:hover,
            summary[class*="px-"][class*="py-"]:hover {
                transform: translateY(-2px);
                box-shadow: 0 8px 20px -6px rgba(5, 33, 79, 0.28);
            }
            a[class*="px-"][class*="py-"]:active,
            button[class*="px-"][class*="py-"]:active,
            summary[class*="px-"][class*="py-"]:active {
                transform: translateY(0) scale(0.98);
            }
            /* Keep nav dropdown links smooth without vertical lift */
            details[data-mobile-menu] a:hover,
            header nav a:not([class*="border"]):hover {
                transform: none;
                box-shadow: none;
            }
            /* Arrow nudge on inline links */
            a span[aria-hidden="true"] {
                display: inline-block;
                transition: transform 200ms cubic-bezier(0.22, 1, 0.36, 1);
            }
            a:hover span[aria-hidden="true"] {
                transform: translateX(4px);
            }
            /* Smooth card lift on feature, statutory, and info cards */
            section .shadow-sm,
            section .shadow-xl,
            section .shadow-2xl,
            section .group.bg-white,
            section details.border {
                transition: transform 260ms cubic-bezier(0.22, 1, 0.36, 1),
                            box-shadow 260ms ease,
                            border-color 240ms ease,
                            background-color 260ms ease;
            }
            section .shadow-sm:hover,
            section .group.bg-white:hover,
            section .shadow-2xl:hover {
                transform: translateY(-4px);
                box-shadow: 0 18px 36px -12px rgba(5, 33, 79, 0.22);
            }
        }
        @media (max-width: 767px) {
            body, section, header, footer,
            h1, h2, h3, h4, p, li, summary,
            .text-left, .text-right {
                text-align: center !important;
            }
            section .justify-start,
            section .justify-end,
            footer .justify-between,
            footer .justify-start,
            footer .justify-end {
                justify-content: center !important;
            }
            section .items-start,
            section .items-end,
            footer .items-start,
            footer .items-end {
                align-items: center !important;
            }
            section p.flex,
            section nav.flex,
            section .inline-flex,
            section .flex-wrap,
            footer .flex,
            footer .flex-wrap {
                justify-content: center !important;
            }
            section .max-w-md,
            section .max-w-xl,
            section .max-w-2xl,
            section .max-w-3xl {
                margin-inline: auto !important;
            }
            .keep-left,
            .keep-left .text-left,
            .keep-left p,
            .keep-left li,
            .keep-left summary,
            .keep-left summary > span:first-child,
            .keep-left h1, .keep-left h2, .keep-left h3, .keep-left h4,
            .keep-left dt,
            .keep-left th:first-child,
            .keep-left td:first-child {
                text-align: left !important;
            }
            .keep-left dd,
            .keep-left th:last-child,
            .keep-left td:last-child {
                text-align: right !important;
            }
            .keep-left .flex {
                justify-content: space-between !important;
            }
            .keep-left .faq-icon {
                justify-content: center !important;
                text-align: center !important;
            }
            .keep-right,
            .keep-right a {
                text-align: right !important;
            }
        }
    </style>
    @include('partials.marketing.rich-text-styles')
</head>
<body class="bg-white text-slate-800 antialiased font-sans">
    @include('partials.marketing.announcement')

    @yield('content')

    @include('partials.marketing.footer')

    @stack('scripts')
</body>
</html>
