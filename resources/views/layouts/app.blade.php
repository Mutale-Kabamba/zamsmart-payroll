<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow, noarchive">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'ZamSmart Payroll')</title>
    <link rel="manifest" href="/manifest.webmanifest">
    <meta name="theme-color" content="#05214f">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="ZamSmart">
    <link rel="icon" href="/favicon.ico" sizes="any">
    <link rel="icon" type="image/png" sizes="192x192" href="/icons/icon-192.png">
    <link rel="apple-touch-icon" href="/icons/apple-touch-icon.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Titillium+Web:wght@300;400;600;700&display=swap" rel="stylesheet">
    @php
        $__layoutBrand = \App\Support\CompanyBrand::for(auth()->user()?->company);
        $__pal = $__layoutBrand['palette'];
        $__b = $__layoutBrand['allowed'];
        // Tenant palette -> Tailwind colour variables (rgb channels; see resources/css/tailwind-theme.json).
        $__twColors = [
            'navy' => $__pal['btn_primary_bg'], 'navy-700' => $__pal['btn_primary_hover'], 'navy-800' => $__pal['btn_primary_bg'],
            'navy-900' => $__pal['primary_on_light'], 'navy-950' => $__pal['primary_on_light'],
            'accent' => $__pal['accent_on_light'], 'accent-light' => $__pal['accent_hover'],
            'teal-50' => $__b ? $__pal['primary_soft'] : '#eff7ff',
            'teal-100' => $__b ? $__pal['accent_soft'] : '#dbeeff',
            'teal-200' => $__b ? $__pal['primary_border'] : '#bfe0ff',
            'teal-300' => $__b ? $__pal['accent_on_light'] : '#7cc0ff',
            'teal-400' => $__b ? $__pal['accent_on_light'] : '#4aa8ff',
            'teal-500' => $__b ? $__pal['accent_on_light'] : '#1d7be0',
            'teal-600' => $__b ? $__pal['btn_primary_bg'] : '#0a3d8f',
            'teal-700' => $__b ? $__pal['primary_on_light'] : '#082f70',
            'teal-800' => $__b ? $__pal['primary_on_light'] : '#05214f',
            'teal-900' => $__b ? $__pal['primary_on_light'] : '#031634',
        ];
    @endphp
    <style>
        :root {
            --zs-font-sans: {!! $__layoutBrand['font']['css'] !!};
            @foreach($__twColors as $__name => $__hex)
            --zs-{{ $__name }}: {{ \App\Support\CompanyBrand::rgbChannels($__hex) }};
            @endforeach
        }
    </style>
    @include('partials.frontend-assets', ['alpine' => true])
    @include('partials.display-preferences')
    <style>
        body { font-family: {!! $__layoutBrand['font']['css'] !!}; }
        :root {
            --brand-primary: {{ $__layoutBrand['primary'] }};
            --brand-on-primary: {{ $__pal['on_primary'] }};
            --brand-primary-hover: {{ $__pal['primary_hover'] }};
            --brand-primary-soft: {{ $__pal['primary_soft'] }};
            --brand-accent: {{ $__layoutBrand['accent'] }};
            --brand-on-accent: {{ $__pal['on_accent'] }};
            --brand-accent-hover: {{ $__pal['accent_hover'] }};
            --brand-radius-card: {{ $__layoutBrand['radius']['card'] }};
            --brand-radius-btn: {{ $__layoutBrand['radius']['btn'] }};
        }
        @if($__layoutBrand['allowed'])
        @php $__isLightSidebar = $__pal['sidebar_is_light'] || in_array($__layoutBrand['portal_theme'], ['hub', 'minimal'], true); @endphp
        @if($__layoutBrand['portal_theme'] === 'default')
        aside[data-zs-sidebar] {
            background-color: {{ $__pal['sidebar_bg'] }} !important;
            color: {{ $__pal['sidebar_text'] }} !important;
            border-color: {{ $__pal['sidebar_border'] }} !important;
        }
        aside[data-zs-sidebar] a,
        aside[data-zs-sidebar] button {
            color: {{ $__pal['sidebar_is_light'] ? '#334155' : $__pal['sidebar_muted'] }};
        }
        aside[data-zs-sidebar] a:hover,
        aside[data-zs-sidebar] button:hover {
            background-color: {{ $__pal['sidebar_active_bg'] }} !important;
            color: {{ $__pal['sidebar_text'] }} !important;
        }
        @endif
        @if($__pal['sidebar_is_light'])
        /* Adaptive Light/White Sidebar Contrast — black logo, contrast-safe accent text & icons */
        aside[data-zs-sidebar] {
            background-color: #ffffff !important;
            color: {{ $__pal['accent_on_light'] }} !important;
            border-right: 1px solid #e2e8f0 !important;
        }
        aside[data-zs-sidebar] img[src*="/brand-logo/"],
        aside[data-zs-sidebar] img[src*="/branding/logo"] {
            filter: brightness(0);
        }
        aside[data-zs-sidebar] [class*="border-white"],
        aside[data-zs-sidebar] [class*="border-b"],
        aside[data-zs-sidebar] [class*="border-t"] {
            border-color: #e2e8f0 !important;
        }
        aside[data-zs-sidebar] [class*="bg-navy-950"],
        aside[data-zs-sidebar] [class*="bg-white/"] {
            background-color: #f8fafc !important;
        }
        aside[data-zs-sidebar] a,
        aside[data-zs-sidebar] button {
            color: {{ $__pal['accent_on_light'] }} !important;
        }
        aside[data-zs-sidebar] a svg,
        aside[data-zs-sidebar] button svg {
            color: {{ $__pal['accent_on_light'] }} !important;
        }
        aside[data-zs-sidebar] a:hover,
        aside[data-zs-sidebar] button:hover {
            background-color: {{ $__pal['accent_soft'] }} !important;
            color: {{ $__pal['primary_on_light'] }} !important;
        }
        aside[data-zs-sidebar] a:hover svg,
        aside[data-zs-sidebar] button:hover svg {
            color: {{ $__pal['primary_on_light'] }} !important;
        }
        aside[data-zs-sidebar] .text-white,
        aside[data-zs-sidebar] [class*="text-white/"] {
            color: {{ $__pal['accent_on_light'] }} !important;
        }
        aside[data-zs-sidebar] .text-accent-light {
            color: {{ $__pal['accent_on_light'] }} !important;
        }
        aside[data-zs-sidebar] a.zs-curved-active,
        aside[data-zs-sidebar] a[aria-current="page"] {
            background-color: {{ $__pal['accent_soft'] }} !important;
            color: {{ $__pal['primary_on_light'] }} !important;
            font-weight: 700 !important;
        }
        aside[data-zs-sidebar] a.zs-curved-active svg,
        aside[data-zs-sidebar] a[aria-current="page"] svg {
            color: {{ $__pal['primary_on_light'] }} !important;
        }
        aside[data-zs-sidebar] .zs-curved-active::before,
        aside[data-zs-sidebar] .zs-curved-active::after {
            display: none !important;
        }
        aside[data-zs-sidebar] form button[type="submit"] {
            border-color: {{ $__pal['accent_on_light'] }} !important;
            color: {{ $__pal['accent_on_light'] }} !important;
            background-color: #ffffff !important;
        }
        aside[data-zs-sidebar] form button[type="submit"]:hover {
            background-color: {{ $__pal['btn_primary_bg'] }} !important;
            border-color: {{ $__pal['btn_primary_bg'] }} !important;
            color: {{ $__pal['btn_primary_text'] }} !important;
        }
        /* Match mobile top bar when white sidebar mode is active */
        header[data-zs-mobile-bar="light"] img[src*="/brand-logo/"],
        header[data-zs-mobile-bar="light"] img[src*="/branding/logo"] {
            filter: brightness(0);
        }
        header[data-zs-mobile-bar="light"] a,
        header[data-zs-mobile-bar="light"] button {
            color: {{ $__pal['accent_on_light'] }} !important;
            border-color: #e2e8f0 !important;
        }
        @endif
        @if($__layoutBrand['portal_theme'] === 'curved')
        /* Theme: Curved Brand Shell — borderless soft-tinted KPI tiles, clean 1px hairline cards, pill CTAs */
        @if(! $__pal['sidebar_is_light'])
        body[data-zs-theme="curved"] aside[data-zs-sidebar] { background-color: {{ $__layoutBrand['primary'] }} !important; color: {{ $__pal['on_primary'] }} !important; border-right: none !important; }
        body[data-zs-theme="curved"] aside[data-zs-sidebar] a.zs-curved-active { background-color: #f4f7fb !important; color: {{ $__layoutBrand['primary'] }} !important; }
        @endif
        body[data-zs-theme="curved"] { background-color: #f4f7fb !important; }
        body[data-zs-theme="curved"] main .bg-white.rounded-xl { border-radius: 18px !important; border: 1px solid #e6ebf2 !important; }
        body[data-zs-theme="curved"] main .grid[class*="lg:grid-cols-4"].gap-4 > div:not(:has(input, select, textarea)):nth-child(1),
        body[data-zs-theme="curved"] main .grid[class*="lg:grid-cols-4"].gap-4 > a:nth-child(1) { background-color: {{ $__pal['primary_soft'] }} !important; border: none !important; border-radius: 16px !important; }
        body[data-zs-theme="curved"] main .grid[class*="lg:grid-cols-4"].gap-4 > div:not(:has(input, select, textarea)):nth-child(2),
        body[data-zs-theme="curved"] main .grid[class*="lg:grid-cols-4"].gap-4 > a:nth-child(2) { background-color: {{ $__pal['accent_soft'] }} !important; border: none !important; border-radius: 16px !important; }
        body[data-zs-theme="curved"] main .grid[class*="lg:grid-cols-4"].gap-4 > div:not(:has(input, select, textarea)):nth-child(3),
        body[data-zs-theme="curved"] main .grid[class*="lg:grid-cols-4"].gap-4 > a:nth-child(3) { background-color: #eefbf5 !important; border: none !important; border-radius: 16px !important; }
        body[data-zs-theme="curved"] main .grid[class*="lg:grid-cols-4"].gap-4 > div:not(:has(input, select, textarea)):nth-child(4),
        body[data-zs-theme="curved"] main .grid[class*="lg:grid-cols-4"].gap-4 > a:nth-child(4) { background-color: #f5f3ff !important; border: none !important; border-radius: 16px !important; }
        body[data-zs-theme="curved"] main button[type="submit"]:not([role="menuitem"]),
        body[data-zs-theme="curved"] main a[class*="bg-navy-"],
        body[data-zs-theme="curved"] main a[class*="bg-teal-"] { border-radius: 999px !important; background-color: {{ $__pal['btn_primary_bg'] }} !important; color: {{ $__pal['btn_primary_text'] }} !important; border: none !important; }
        body[data-zs-theme="curved"] main button[type="submit"]:not([role="menuitem"]):hover,
        body[data-zs-theme="curved"] main a[class*="bg-navy-"]:hover,
        body[data-zs-theme="curved"] main a[class*="bg-teal-"]:hover { background-color: {{ $__pal['btn_primary_hover'] }} !important; }
        body[data-zs-theme="curved"] main input:not([type="checkbox"]):not([type="radio"]):not([type="color"]),
        body[data-zs-theme="curved"] main select,
        body[data-zs-theme="curved"] main textarea { border-radius: 10px !important; border: 1px solid #d8e0ea !important; background-color: #f8fafc; }
        body[data-zs-theme="curved"] main thead { background-color: #f4f7fb !important; border-bottom: 1px solid #e6ebf2 !important; }
        body[data-zs-theme="curved"] main thead th { color: #64748b !important; font-weight: 700 !important; }

        @elseif($__layoutBrand['portal_theme'] === 'hub')
        /* Theme: Light HR Hub — bold solid color KPI blocks, clean 1px hairline cards, squared 6px controls */
        body[data-zs-theme="hub"] aside[data-zs-sidebar] { background-color: #ffffff !important; color: #0f172a !important; border-right: 1px solid #e2e8f0 !important; }
        body[data-zs-theme="hub"] { background-color: #f5f7fb !important; }
        body[data-zs-theme="hub"] main .bg-white.rounded-xl { border-radius: 12px !important; border: 1px solid #e5e9f0 !important; }
        body[data-zs-theme="hub"] main .grid[class*="lg:grid-cols-4"].gap-4 > div:not(:has(input, select, textarea)):nth-child(1),
        body[data-zs-theme="hub"] main .grid[class*="lg:grid-cols-4"].gap-4 > a:nth-child(1) { background-color: {{ $__pal['btn_primary_bg'] }} !important; border: none !important; border-radius: 12px !important; }
        body[data-zs-theme="hub"] main .grid[class*="lg:grid-cols-4"].gap-4 > div:not(:has(input, select, textarea)):nth-child(1) *,
        body[data-zs-theme="hub"] main .grid[class*="lg:grid-cols-4"].gap-4 > a:nth-child(1) * { color: {{ $__pal['btn_primary_text'] }} !important; }
        body[data-zs-theme="hub"] main .grid[class*="lg:grid-cols-4"].gap-4 > div:not(:has(input, select, textarea)):nth-child(2),
        body[data-zs-theme="hub"] main .grid[class*="lg:grid-cols-4"].gap-4 > a:nth-child(2) { background-color: {{ $__layoutBrand['accent'] }} !important; border: none !important; border-radius: 12px !important; }
        body[data-zs-theme="hub"] main .grid[class*="lg:grid-cols-4"].gap-4 > div:not(:has(input, select, textarea)):nth-child(2) *,
        body[data-zs-theme="hub"] main .grid[class*="lg:grid-cols-4"].gap-4 > a:nth-child(2) * { color: {{ $__pal['on_accent'] }} !important; }
        body[data-zs-theme="hub"] main .grid[class*="lg:grid-cols-4"].gap-4 > div:not(:has(input, select, textarea)):nth-child(3),
        body[data-zs-theme="hub"] main .grid[class*="lg:grid-cols-4"].gap-4 > a:nth-child(3) { background-color: #0f766e !important; border: none !important; border-radius: 12px !important; }
        body[data-zs-theme="hub"] main .grid[class*="lg:grid-cols-4"].gap-4 > div:not(:has(input, select, textarea)):nth-child(3) *,
        body[data-zs-theme="hub"] main .grid[class*="lg:grid-cols-4"].gap-4 > a:nth-child(3) * { color: #ffffff !important; }
        body[data-zs-theme="hub"] main .grid[class*="lg:grid-cols-4"].gap-4 > div:not(:has(input, select, textarea)):nth-child(4),
        body[data-zs-theme="hub"] main .grid[class*="lg:grid-cols-4"].gap-4 > a:nth-child(4) { background-color: #1e293b !important; border: none !important; border-radius: 12px !important; }
        body[data-zs-theme="hub"] main .grid[class*="lg:grid-cols-4"].gap-4 > div:not(:has(input, select, textarea)):nth-child(4) *,
        body[data-zs-theme="hub"] main .grid[class*="lg:grid-cols-4"].gap-4 > a:nth-child(4) * { color: #ffffff !important; }
        body[data-zs-theme="hub"] main button,
        body[data-zs-theme="hub"] main a[class*="px-"][class*="py-"] { border-radius: 6px !important; }
        body[data-zs-theme="hub"] main input:not([type="checkbox"]):not([type="radio"]):not([type="color"]),
        body[data-zs-theme="hub"] main select,
        body[data-zs-theme="hub"] main textarea { border-radius: 6px !important; border: 1px solid #d1d5db !important; }
        body[data-zs-theme="hub"] main thead { background-color: #f8fafc !important; border-bottom: 1px solid #e2e8f0 !important; }
        body[data-zs-theme="hub"] main thead th { color: #475569 !important; }

        @elseif($__layoutBrand['portal_theme'] === 'minimal')
        /* Theme: Soft Minimal — airy 20px cards, borderless pastel KPI tiles, bold accent pill CTAs */
        body[data-zs-theme="minimal"] aside[data-zs-sidebar] { background-color: #ffffff !important; color: #0f172a !important; border-right: 1px solid #eceef2 !important; }
        body[data-zs-theme="minimal"] { background-color: #f6f7f9 !important; }
        body[data-zs-theme="minimal"] main .bg-white.rounded-xl { border-radius: 20px !important; border: 1px solid #eceef2 !important; }
        body[data-zs-theme="minimal"] main .grid[class*="lg:grid-cols-4"].gap-4 > div:not(:has(input, select, textarea)):nth-child(1),
        body[data-zs-theme="minimal"] main .grid[class*="lg:grid-cols-4"].gap-4 > a:nth-child(1) { background-color: {{ $__pal['primary_soft'] }} !important; border: none !important; border-radius: 20px !important; }
        body[data-zs-theme="minimal"] main .grid[class*="lg:grid-cols-4"].gap-4 > div:not(:has(input, select, textarea)):nth-child(2),
        body[data-zs-theme="minimal"] main .grid[class*="lg:grid-cols-4"].gap-4 > a:nth-child(2) { background-color: {{ $__pal['accent_soft'] }} !important; border: none !important; border-radius: 20px !important; }
        body[data-zs-theme="minimal"] main .grid[class*="lg:grid-cols-4"].gap-4 > div:not(:has(input, select, textarea)):nth-child(3),
        body[data-zs-theme="minimal"] main .grid[class*="lg:grid-cols-4"].gap-4 > a:nth-child(3) { background-color: #dcfce7 !important; border: none !important; border-radius: 20px !important; }
        body[data-zs-theme="minimal"] main .grid[class*="lg:grid-cols-4"].gap-4 > div:not(:has(input, select, textarea)):nth-child(4),
        body[data-zs-theme="minimal"] main .grid[class*="lg:grid-cols-4"].gap-4 > a:nth-child(4) { background-color: #ede9fe !important; border: none !important; border-radius: 20px !important; }
        body[data-zs-theme="minimal"] main button[type="submit"]:not([role="menuitem"]),
        body[data-zs-theme="minimal"] main a[class*="bg-navy-"],
        body[data-zs-theme="minimal"] main a[class*="bg-teal-"] { background-color: {{ $__pal['btn_primary_bg'] }} !important; color: {{ $__pal['btn_primary_text'] }} !important; border-radius: 999px !important; border: none !important; }
        body[data-zs-theme="minimal"] main input:not([type="checkbox"]):not([type="radio"]):not([type="color"]),
        body[data-zs-theme="minimal"] main select,
        body[data-zs-theme="minimal"] main textarea { border-radius: 12px !important; border: 1px solid #e2e8f0 !important; background-color: #f8fafc !important; }
        body[data-zs-theme="minimal"] main thead { background-color: transparent !important; border-bottom: 1px solid #e2e8f0 !important; }
        @endif
        /* Shared clean table & spacing polish across all custom themes */
        body[data-zs-theme="curved"] main table th,
        body[data-zs-theme="curved"] main table td,
        body[data-zs-theme="hub"] main table th,
        body[data-zs-theme="hub"] main table td,
        body[data-zs-theme="minimal"] main table th,
        body[data-zs-theme="minimal"] main table td { padding-top: 0.75rem; padding-bottom: 0.75rem; }
        body[data-zs-theme="curved"] main .bg-white.rounded-xl > h2,
        body[data-zs-theme="hub"] main .bg-white.rounded-xl > h2,
        body[data-zs-theme="minimal"] main .bg-white.rounded-xl > h2 { color: {{ $__pal['primary_on_light'] }}; }
        body[data-zs-theme="curved"] main table thead,
        body[data-zs-theme="hub"] main table thead,
        body[data-zs-theme="minimal"] main table thead { border-radius: 8px; }
        /* Ensure active tab pills and links inside main never render invisible on any theme */
        body[data-zs-theme] main a.bg-navy-900,
        body[data-zs-theme] main a.bg-teal-600,
        body[data-zs-theme] main a.bg-teal-700,
        body[data-zs-theme] main a.bg-teal-800,
        body[data-zs-theme] main button.bg-navy-900,
        body[data-zs-theme] main button.bg-teal-600,
        body[data-zs-theme] main button.bg-teal-700,
        body[data-zs-theme] main button.bg-teal-800 {
            background-color: {{ $__pal['btn_primary_bg'] }} !important;
            color: {{ $__pal['btn_primary_text'] }} !important;
        }
        body[data-zs-theme] main .text-teal-600,
        body[data-zs-theme] main .text-teal-700,
        body[data-zs-theme] main .text-teal-800,
        body[data-zs-theme] main .text-navy-900 {
            color: {{ $__pal['primary_on_light'] }};
        }
        @endif
        .tabular-nums { font-variant-numeric: tabular-nums; }
        [x-cloak] { display: none !important; }
        @media (prefers-reduced-motion: no-preference) {
            a, button, input, select, textarea {
                transition: background-color 150ms ease,
                            border-color 150ms ease,
                            color 150ms ease,
                            opacity 150ms ease;
            }
            main button:not(:disabled):active,
            main a[class*="px-"][class*="py-"]:active {
                opacity: 0.9;
            }
            main .grid > .rounded-xl:hover,
            main .grid > a.rounded-xl:hover {
                border-color: #94a3b8;
            }
            main tbody tr {
                transition: background-color 120ms ease;
            }
        }
        @media (max-width: 767px) {
            /* Clean, readable mobile layout: left-aligned forms & headings, touch-friendly targets, smooth table scrolling */
            main {
                padding-left: 0.875rem !important;
                padding-right: 0.875rem !important;
                padding-top: 1.25rem !important;
                padding-bottom: 1.5rem !important;
            }
            main h1 {
                font-size: 1.5rem !important;
                line-height: 1.25 !important;
            }
            main h2 {
                font-size: 1.125rem !important;
                line-height: 1.3 !important;
            }
            main input:not([type="checkbox"]):not([type="radio"]):not([type="file"]):not([type="color"]),
            main select,
            main textarea {
                font-size: 16px !important; /* Prevents iOS Safari auto-zoom on focus */
                max-width: 100%;
                min-width: 0;
            }
            main input[type="date"],
            main input[type="month"],
            main input[type="time"] {
                -webkit-appearance: none;
                appearance: none;
                width: 100% !important;
                min-width: 0 !important;
                max-width: 100% !important;
                height: 44px;
                min-height: 44px;
                line-height: 1.4;
                display: block !important;
                box-sizing: border-box !important;
                text-align: left !important;
                background-color: #ffffff;
            }
            main input[type="date"]::-webkit-date-and-time-value,
            main input[type="month"]::-webkit-date-and-time-value,
            main input[type="time"]::-webkit-date-and-time-value {
                text-align: left;
                min-height: 1.4em;
            }
            main form,
            main form > div,
            main .bg-white.rounded-xl {
                min-width: 0;
                max-width: 100%;
            }
            main button:not([role="switch"]),
            main a[class*="px-"][class*="py-"] {
                min-height: 38px;
            }
            /* Prevent tables from breaking or squeezing on narrow screens */
            main .overflow-x-auto {
                -webkit-overflow-scrolling: touch;
            }
            main table {
                min-width: 560px;
            }
            main table th,
            main table td {
                padding: 0.625rem 0.75rem !important;
                font-size: 0.8125rem !important;
                white-space: nowrap;
            }
            /* Keep action button groups neatly wrapped on small screens */
            main .flex.items-center.gap-2,
            main .flex.items-center.gap-3 {
                flex-wrap: wrap;
            }
            /* Comfortable card padding on phones */
            main .p-6 {
                padding: 1rem !important;
            }
        }
    </style>
</head>
<body data-zs-theme="{{ $__layoutBrand['portal_theme'] }}" class="bg-slate-50 text-slate-900 min-h-screen font-sans antialiased" x-data="{ sidebarOpen: false }" @keydown.escape.window="sidebarOpen = false">
    @include('partials.skip-link')
    @php
        $user = auth()->user();
        // Things waiting for this person's approval (staff), and whether an employee manages anyone (portal).
        $approvalCount = $user->isEmployerStaff() ? (int) rescue(fn () => app(\App\Services\ApprovalService::class)->waitingOn($user)->count(), 0, false) : 0;
        $isLineManager = ! $user->isEmployerStaff() && $user->employee && $user->employee->directReports()->exists();
        $loanPendingCount = $user->isEmployerStaff() ? (int) rescue(fn () => \App\Models\EmployeeLoan::where('status', 'pending')->count(), 0, false) : 0;
        $bankPendingCount = $user->isEmployerStaff() ? (int) rescue(fn () => \App\Models\BankDetailChange::where('status', 'pending')->count(), 0, false) : 0;

        $staffTopItems = $user->isEmployerStaff() ? [
            ['route' => 'dashboard', 'pattern' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6'],
            ['route' => 'approvals.index', 'pattern' => 'approvals.*', 'label' => 'Approvals', 'badge' => $approvalCount, 'icon' => 'M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z'],
            ['route' => 'assistant.index', 'pattern' => 'assistant.*', 'label' => 'Ask ZamSmart', 'icon' => 'M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z'],
        ] : [];

        // Sidebar grouped by task: pay people, manage people, time & leave, then settings (in three sections).
        $staffGroups = $user->isEmployerStaff() ? [
            [
                'key' => 'payroll',
                'label' => 'Pay & Compliance',
                'icon' => 'M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z',
                'patterns' => ['payroll.*', 'loans.*', 'contractors.*', 'piece-work.*', 'compliance.*', 'accounting.*', 'reports.builder*'],
                'items' => [
                    ['route' => 'payroll.index', 'pattern' => ['payroll.index', 'payroll.show', 'payroll.wage-bill*'], 'label' => 'Payroll Runs'],
                    ['route' => 'piece-work.index', 'pattern' => 'piece-work.*', 'label' => 'Piece Work Logs'],
                    ['route' => 'accounting.index', 'pattern' => 'accounting.*', 'label' => 'Accounting & Journals'],
                    ['route' => 'reports.builder', 'pattern' => 'reports.builder*', 'label' => 'Custom Report Builder'],
                    ['route' => 'compliance.index', 'pattern' => 'compliance.*', 'label' => 'Statutory Returns'],
                    ['route' => 'payroll.adjustments.index', 'pattern' => 'payroll.adjustments.*', 'label' => 'Pay Adjustments'],
                    ['route' => 'loans.index', 'pattern' => 'loans.*', 'label' => 'Loans & Advances', 'badge' => $loanPendingCount],
                    ['route' => 'contractors.index', 'pattern' => 'contractors.*', 'label' => 'Contractors'],
                    ['route' => 'payroll.gross-up.index', 'pattern' => 'payroll.gross-up.*', 'label' => 'Gross-Up Calculator'],
                ],
            ],
            [
                'key' => 'people',
                'label' => 'People',
                'icon' => 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z',
                'patterns' => ['employees.*', 'documents.*', 'bank-changes.*', 'disciplinary.*', 'settings.onboarding.*'],
                'items' => [
                    ['route' => 'employees.index', 'pattern' => ['employees.index', 'employees.create', 'employees.edit', 'employees.documents*'], 'label' => 'Employees'],
                    ['route' => 'employees.import.create', 'pattern' => 'employees.import.*', 'label' => 'Bulk Import'],
                    ['route' => 'employees.self-onboarding.index', 'pattern' => 'employees.self-onboarding.*', 'label' => 'Self-Onboarding Links'],
                    ['route' => 'documents.index', 'pattern' => 'documents.*', 'label' => 'Documents'],
                    ['route' => 'disciplinary.index', 'pattern' => 'disciplinary.*', 'label' => 'Disciplinary Log'],
                    ['route' => 'bank-changes.index', 'pattern' => 'bank-changes.*', 'label' => 'Bank Changes', 'badge' => $bankPendingCount],
                    ['route' => 'employees.exit-settlement.index', 'pattern' => 'employees.exit-settlement.*', 'label' => 'Exit & Gratuity'],
                    ['route' => 'settings.onboarding.index', 'pattern' => 'settings.onboarding.*', 'label' => 'Data & Templates'],
                ],
            ],
            [
                'key' => 'time',
                'label' => 'Time & Leave',
                'icon' => 'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z',
                'patterns' => ['leave.*', 'attendance.*'],
                'items' => [
                    ['route' => 'leave.index', 'pattern' => 'leave.*', 'label' => 'Leave'],
                    ...($user->can('use-attendance') ? [['route' => 'attendance.index', 'pattern' => 'attendance.*', 'label' => 'Attendance']] : []),
                ],
            ],
            [
                'key' => 'settings',
                'label' => 'Settings',
                'icon' => 'M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z',
                'patterns' => ['settings.index', 'settings.company', 'settings.departments.*', 'settings.whatsapp.*', 'settings.statutory', 'settings.components.*', 'settings.benefits.*', 'settings.document-requirements.*', 'settings.leave-types.*', 'settings.working-hours.*', 'settings.approvals.*', 'settings.team.*', 'settings.roles.*', 'settings.branding.*', 'settings.billing.*'],
                'items' => [
                    ['section' => 'Company', 'route' => 'settings.company', 'pattern' => ['settings.index', 'settings.company'], 'label' => 'Company Profile'],
                    ...($user->can('manage-settings') ? [['route' => 'settings.departments.index', 'pattern' => 'settings.departments.*', 'label' => 'Departments']] : []),
                    ...($user->can('manage-settings') ? [['route' => 'settings.branding.index', 'pattern' => 'settings.branding.*', 'label' => 'Branding']] : []),
                    ...($user->can('manage-settings') ? [['route' => 'settings.billing.index', 'pattern' => 'settings.billing.*', 'label' => 'Plan & Billing']] : []),
                    ['section' => 'Payroll rules', 'route' => 'settings.statutory', 'pattern' => 'settings.statutory', 'label' => 'Statutory & Wages'],
                    ['route' => 'settings.components.index', 'pattern' => 'settings.components.*', 'label' => 'Pay Components'],
                    ...($user->can('manage-settings') ? [['route' => 'settings.benefits.index', 'pattern' => 'settings.benefits.*', 'label' => 'Health & Pension']] : []),
                    ['route' => 'settings.working-hours.index', 'pattern' => 'settings.working-hours.*', 'label' => 'Working Hours'],
                    ['route' => 'settings.leave-types.index', 'pattern' => 'settings.leave-types.*', 'label' => 'Leave Types'],
                    ['section' => 'Team & workflow', 'route' => 'settings.approvals.index', 'pattern' => 'settings.approvals.*', 'label' => 'Approval Chains'],
                    ...($user->can('manage-team') ? [['route' => 'settings.team.index', 'pattern' => 'settings.team.*', 'label' => 'Team & Access']] : []),
                    ...($user->can('manage-team') ? [['route' => 'settings.roles.index', 'pattern' => 'settings.roles.*', 'label' => 'Roles & Permissions']] : []),
                    ['route' => 'settings.document-requirements.index', 'pattern' => 'settings.document-requirements.*', 'label' => 'Document Setup'],
                    ...($user->can('manage-settings') ? [['route' => 'settings.whatsapp.index', 'pattern' => 'settings.whatsapp.*', 'label' => 'WhatsApp Alerts']] : []),
                ],
            ],
        ] : [];

        // Breadcrumb for the current page, worked out from the sidebar (e.g. "People › Employees").
        $__navCrumb = null;
        foreach ($staffGroups as $__g) {
            foreach ($__g['items'] as $__i) {
                if (request()->routeIs(...(array) $__i['pattern'])) {
                    $__navCrumb = [$__g['label'], $__i['label'], route($__i['route']), request()->routeIs($__i['route'])];
                    break 2;
                }
            }
        }

        $portalNavItems = ! $user->isEmployerStaff() ? [
            ['route' => 'portal.index', 'pattern' => 'portal.index', 'label' => 'Home', 'icon' => 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6'],
            ['route' => 'portal.payslips', 'pattern' => 'portal.payslips', 'label' => 'Payslips', 'icon' => 'M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l3.5-2 3.5 2 3.5-2 3.5 2z'],
            ['route' => 'portal.leave', 'pattern' => 'portal.leave*', 'label' => 'Leave', 'icon' => 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z'],
            ['route' => 'portal.documents', 'pattern' => 'portal.documents*', 'label' => 'Documents', 'icon' => 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z'],
            ['route' => 'portal.requests', 'pattern' => 'portal.requests', 'label' => 'Requests', 'icon' => 'M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z'],
            ['route' => 'portal.profile', 'pattern' => 'portal.profile*', 'label' => 'My Profile', 'icon' => 'M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z'],
            ...($isLineManager ? [['route' => 'portal.approvals', 'pattern' => 'portal.approvals', 'label' => 'Team approvals', 'icon' => 'M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z']] : []),
        ] : [];
        $navItems = $portalNavItems;
    @endphp

    <div class="min-h-screen flex flex-col md:flex-row {{ $user->isEmployerStaff() ? '' : 'pb-16 md:pb-0' }}">
        {{-- Mobile Top Bar (adapts automatically to light/white vs dark sidebar mode) --}}
        @php
            $__mobileLight = $__pal['sidebar_is_light'] || in_array($__layoutBrand['portal_theme'], ['hub', 'minimal'], true);
        @endphp
        <header data-zs-mobile-bar="{{ $__pal['sidebar_is_light'] ? 'light' : ($__mobileLight ? 'theme-light' : 'dark') }}" class="md:hidden sticky top-0 z-30 h-14 px-4 relative flex items-center justify-center border-b {{ $__mobileLight ? 'bg-white text-slate-900 border-slate-200' : 'bg-navy-900 text-white border-white/10' }}">
            <a href="{{ $user->isEmployerStaff() ? route('dashboard') : route('portal.index') }}" class="flex items-center gap-2 font-bold text-base tracking-tight min-w-0 {{ $__mobileLight ? 'text-slate-900' : 'text-white' }}">
                <span class="inline-flex h-6 w-6 rounded items-center justify-center text-[11px] font-black shrink-0"
                      style="background: {{ $__layoutBrand['accent'] }}; color: {{ $__pal['on_accent'] }};">
                    {{ strtoupper(substr($user->company?->name ?? 'Z', 0, 1)) }}
                </span>
                <span class="truncate">{{ $user->company?->name ?? 'ZamSmart Payroll' }}</span>
            </a>
            <button type="button" @click="sidebarOpen = true"
                class="absolute left-3 inline-flex items-center justify-center h-9 w-9 rounded-lg border transition {{ $__mobileLight ? 'border-slate-200 text-slate-700 hover:bg-slate-100' : 'border-white/20 text-white hover:bg-white/10' }}"
                aria-label="Open menu">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                </svg>
            </button>
            <div class="absolute right-3" x-data="{ open: false, mode: window.zsDisplay ? window.zsDisplay.mode() : 'light' }" @keydown.escape.window="open = false">
                <button type="button" @click="open = !open" aria-label="Account menu" class="inline-flex items-center focus:outline-none">
                    @if($user->avatar_path)
                        <img src="{{ route('profile.avatar') }}?v={{ $user->updated_at?->timestamp }}" alt="{{ $user->name }}" class="h-8 w-8 rounded-full object-cover border {{ $__mobileLight ? 'border-slate-300' : 'border-accent' }}">
                    @else
                        <span class="inline-flex h-8 w-8 items-center justify-center rounded-full text-xs font-bold border {{ $__mobileLight ? 'bg-slate-100 border-slate-200 text-slate-700' : 'bg-accent/25 border-accent/60 text-white' }}">{{ $user->initials() }}</span>
                    @endif
                </button>
                <div x-show="open" x-cloak @click.outside="open = false" role="menu"
                     class="fixed right-3 top-14 z-50 w-52 rounded-xl border border-slate-200 bg-white py-1.5 text-left text-xs text-slate-700">
                    <div class="px-3.5 py-2 border-b border-slate-100">
                        <p class="font-semibold text-slate-900 truncate">{{ $user->name }}</p>
                        <p class="text-[11px] text-slate-500 truncate">{{ $user->roleLabel() }}</p>
                    </div>
                    <a href="{{ route('profile.show') }}" role="menuitem" class="block px-3.5 py-2 font-medium hover:bg-slate-50">Profile</a>
                    <a href="{{ route('display.show') }}" role="menuitem" class="block px-3.5 py-2 font-medium hover:bg-slate-50">Display</a>
                    <button type="button" role="menuitem"
                            @click="mode = mode === 'dark' ? 'light' : 'dark'; window.zsDisplay && window.zsDisplay.setMode(mode)"
                            class="w-full text-left px-3.5 py-2 font-medium hover:bg-slate-50">
                        <span x-text="mode === 'dark' ? 'Light Mode' : 'Dark Mode'"></span>
                    </button>
                    <div class="my-1 border-t border-slate-100"></div>
                    <form method="POST" action="{{ route('logout') }}" onsubmit="window.zsClearPrivate && zsClearPrivate()">
                        @csrf
                        <button type="submit" role="menuitem" class="w-full text-left px-3.5 py-2 font-medium text-rose-600 hover:bg-rose-50">Sign out</button>
                    </form>
                </div>
            </div>
        </header>

        {{-- Mobile Sidebar Backdrop --}}
        <div x-show="sidebarOpen" x-cloak
             x-transition:enter="ease-out duration-200" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
             x-transition:leave="ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
             @click="sidebarOpen = false"
             class="fixed inset-0 z-40 bg-slate-950/50 backdrop-blur-[1px] md:hidden"></div>

        {{-- Fixed Left Sidebar Navigation (dedicated design per portal theme) --}}
        @if($__layoutBrand['portal_theme'] === 'minimal')
            @include('layouts.sidebars.minimal')
        @elseif($__layoutBrand['portal_theme'] === 'curved')
            @include('layouts.sidebars.curved')
        @elseif($__layoutBrand['portal_theme'] === 'hub')
            @include('layouts.sidebars.hub')
        @else
        <aside data-zs-sidebar :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full md:translate-x-0'"
               class="fixed inset-y-0 left-0 z-50 w-64 shrink-0 bg-navy-900 text-white border-r border-white/10 flex flex-col transition-transform duration-200 ease-out md:sticky md:top-0 md:h-screen">

            {{-- Brand Header (clean wordmark, no logo image in side nav) --}}
            <div class="px-5 h-16 flex items-center justify-between border-b border-white/10 shrink-0">
                <a href="{{ $user->isEmployerStaff() ? route('dashboard') : route('portal.index') }}" class="flex items-center gap-2.5 font-bold text-lg text-white tracking-tight min-w-0">
                    <span class="inline-flex h-7 w-7 rounded-lg items-center justify-center text-xs font-black shrink-0"
                          style="background: {{ $__layoutBrand['accent'] }}; color: {{ $__pal['on_accent'] }};">
                        {{ strtoupper(substr($user->company?->name ?? 'Z', 0, 1)) }}
                    </span>
                    <span class="truncate">{{ $user->company?->name ?? 'ZamSmart Payroll' }}</span>
                </a>
                <button type="button" @click="sidebarOpen = false" class="md:hidden p-1.5 rounded-lg text-white/60 hover:text-white hover:bg-white/10" aria-label="Close menu">✕</button>
            </div>

            {{-- Company Subtitle --}}
            @php $workspaces = $user->isEmployerStaff() ? $user->switchableMemberships() : collect(); @endphp
            @if($user->company && $workspaces->count() > 1)
                <div x-data="{ open: false }" @click.outside="open = false" @keydown.escape="open = false" class="relative border-b border-white/10 bg-white/[0.03]">
                    <button type="button" @click="open = ! open" :aria-expanded="open" aria-haspopup="true"
                            class="w-full px-5 py-3 flex items-center gap-2 text-left hover:bg-white/5">
                        <span class="min-w-0 flex-1">
                            <span class="block text-[10px] uppercase tracking-widest text-accent-light font-semibold">Workspace · {{ $workspaces->count() }} companies</span>
                            <span class="block text-sm font-semibold text-white truncate mt-0.5">{{ $user->company->name }}</span>
                        </span>
                        <svg class="w-4 h-4 text-white/50 shrink-0 transition" :class="open && 'rotate-180'" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                    </button>
                    <div x-show="open" x-cloak x-transition class="absolute left-3 right-3 top-full z-20 mt-1 rounded-lg bg-white text-slate-800 border border-slate-200 py-1.5 max-h-80 overflow-y-auto">
                        @foreach($workspaces as $ws)
                            @if($ws->company_profile_id === $user->company_profile_id)
                                <div class="px-3 py-2 flex items-center gap-2 text-sm font-semibold text-navy" aria-current="true">
                                    <span class="h-2 w-2 rounded-full bg-accent shrink-0" aria-hidden="true"></span><span class="truncate">{{ $ws->company->name }}</span>
                                </div>
                            @elseif($ws->company->isApproved())
                                <form method="POST" action="{{ route('companies.switch', $ws->company) }}">
                                    @csrf
                                    <button class="w-full px-3 py-2 flex items-center gap-2 text-left text-sm hover:bg-slate-50">
                                        <span class="h-2 w-2 shrink-0" aria-hidden="true"></span>
                                        <span class="truncate flex-1">{{ $ws->company->name }}</span>
                                        <span class="text-[10px] text-slate-400">{{ $ws->role === 'admin' ? 'Admin' : 'HR' }}</span>
                                    </button>
                                </form>
                            @else
                                <div class="px-3 py-2 flex items-center gap-2 text-sm text-slate-400"><span class="h-2 w-2 shrink-0"></span><span class="truncate flex-1">{{ $ws->company->name }}</span><span class="text-[10px]">Pending</span></div>
                            @endif
                        @endforeach
                        <a href="{{ route('companies.index') }}" class="mt-1 block border-t border-slate-100 px-3 pt-2.5 pb-1.5 text-xs font-semibold text-teal-700 hover:underline">All my companies →</a>
                    </div>
                </div>
            @elseif($user->company)
                <div class="px-5 py-3 border-b border-white/10 bg-white/[0.03]">
                    <div class="text-[10px] uppercase tracking-widest text-accent-light font-semibold">Workspace</div>
                    <div class="text-sm font-semibold text-white truncate mt-0.5">{{ $user->company->name }}</div>
                </div>
            @endif

            @if($user->isEmployerStaff())
                <div class="px-3 pt-3">
                    <button type="button" x-data @click="$dispatch('open-palette')"
                            class="w-full flex items-center gap-2 rounded-lg border border-white/15 bg-transparent hover:bg-white/10 px-3 py-1.5 text-xs text-white/70">
                        <svg class="w-3.5 h-3.5 text-white/50" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z"/></svg>
                        <span class="flex-1 text-left">Search…</span>
                        <kbd class="hidden md:inline rounded border border-white/20 px-1.5 text-[10px] font-semibold text-white/50">Ctrl K</kbd>
                    </button>
                </div>
            @endif

            {{-- Primary Navigation Links --}}
            <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-1 text-sm">
                @if($user->isEmployerStaff())
                    <div class="px-3 pb-1.5 text-[10px] font-bold uppercase tracking-widest text-white/40">Overview</div>
                    @foreach($staffTopItems as $item)
                        @php $active = request()->routeIs($item['pattern']); @endphp
                        <a href="{{ route($item['route']) }}"
                           class="flex items-center gap-3 px-3 py-2 rounded-lg transition {{ $active ? 'bg-white/15 text-white font-semibold border-l-2 border-accent' : 'text-white/75 hover:bg-white/10 hover:text-white' }}">
                            <svg class="w-4 h-4 shrink-0 {{ $active ? 'text-accent' : 'text-white/50' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="{{ $item['icon'] }}"/>
                            </svg>
                            <span class="truncate">{{ $item['label'] }}</span>
                            @if(! empty($item['badge']))
                                <span class="ml-auto shrink-0 min-w-5 px-1.5 py-0.5 rounded-full bg-accent text-navy-950 text-[10px] font-bold text-center">{{ $item['badge'] }}</span>
                            @endif
                        </a>
                    @endforeach

                    @php
                        $activeGroupKey = collect($staffGroups)->first(fn ($g) => request()->routeIs(...$g['patterns']))['key'] ?? null;
                    @endphp
                    <div class="pt-3 space-y-1" x-data="{ openGroup: @js($activeGroupKey) }">
                        @foreach($staffGroups as $group)
                            @php
                                $groupActive = $activeGroupKey === $group['key'];
                                $groupBadge = collect($group['items'])->sum(fn ($i) => (int) ($i['badge'] ?? 0));
                            @endphp
                            <div class="space-y-0.5">
                                <button type="button" @click="openGroup = openGroup === '{{ $group['key'] }}' ? null : '{{ $group['key'] }}'"
                                        :aria-expanded="openGroup === '{{ $group['key'] }}'"
                                        class="w-full flex items-center gap-3 px-3 py-2 rounded-lg transition text-left {{ $groupActive ? 'bg-white/10 text-white font-semibold' : 'text-white/75 hover:bg-white/10 hover:text-white' }}">
                                    <svg class="w-4 h-4 shrink-0 {{ $groupActive ? 'text-accent' : 'text-white/50' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="{{ $group['icon'] }}"/>
                                    </svg>
                                    <span class="flex-1 truncate">{{ $group['label'] }}</span>
                                    @if($groupBadge > 0)
                                        <span x-show="openGroup !== '{{ $group['key'] }}'" class="shrink-0 min-w-5 px-1.5 py-0.5 rounded-full bg-accent text-navy-950 text-[10px] font-bold text-center">{{ $groupBadge }}</span>
                                    @endif
                                    <svg class="w-3.5 h-3.5 text-white/45 transition-transform duration-150 shrink-0" :class="openGroup === '{{ $group['key'] }}' && 'rotate-180'" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                                    </svg>
                                </button>
                                <div x-show="openGroup === '{{ $group['key'] }}'" x-cloak x-transition.opacity.duration.150ms class="ml-5 pl-3 border-l border-white/15 space-y-0.5 py-0.5">
                                    @foreach($group['items'] as $sub)
                                        @if(! empty($sub['section']))
                                            <div class="px-2.5 pb-0.5 {{ $loop->first ? 'pt-1' : 'pt-2.5' }} text-[10px] font-bold uppercase tracking-wider text-white/35">{{ $sub['section'] }}</div>
                                        @endif
                                        @php
                                            $subPattern = is_array($sub['pattern']) ? $sub['pattern'] : [$sub['pattern']];
                                            $subActive = request()->routeIs(...$subPattern);
                                        @endphp
                                        <a href="{{ route($sub['route']) }}"
                                           class="flex items-center gap-2 px-2.5 py-1.5 rounded-md text-[13px] transition {{ $subActive ? 'bg-white/15 text-white font-semibold' : 'text-white/65 hover:bg-white/10 hover:text-white' }}">
                                            <span class="truncate flex-1">{{ $sub['label'] }}</span>
                                            @if(! empty($sub['badge']))
                                                <span class="shrink-0 min-w-4 px-1 py-0.5 rounded-full bg-accent text-navy-950 text-[10px] font-bold text-center leading-none">{{ $sub['badge'] }}</span>
                                            @endif
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="px-3 pb-1.5 text-[10px] font-bold uppercase tracking-widest text-white/40">Self-Service</div>
                    @foreach($portalNavItems as $item)
                        @php $active = request()->routeIs($item['pattern']); @endphp
                        <a href="{{ route($item['route']) }}"
                           class="flex items-center gap-3 px-3 py-2.5 rounded-lg transition {{ $active ? 'bg-white/15 text-white font-semibold border-l-2 border-accent' : 'text-white/75 hover:bg-white/10 hover:text-white' }}">
                            <svg class="w-4 h-4 shrink-0 {{ $active ? 'text-accent' : 'text-white/50' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="{{ $item['icon'] }}"/>
                            </svg>
                            <span class="truncate">{{ $item['label'] }}</span>
                        </a>
                    @endforeach
                @endif

                <div class="pt-4 px-3 pb-1.5 text-[10px] font-bold uppercase tracking-widest text-white/40">Account</div>
                @if($user->isEmployerStaff())
                    @php $profileActive = request()->routeIs('profile.*'); @endphp
                    <a href="{{ route('profile.show') }}"
                       class="flex items-center gap-3 px-3 py-2 rounded-lg transition {{ $profileActive ? 'bg-white/15 text-white font-semibold border-l-2 border-accent' : 'text-white/75 hover:bg-white/10 hover:text-white' }}">
                        <svg class="w-4 h-4 shrink-0 {{ $profileActive ? 'text-accent' : 'text-white/50' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                        </svg>
                        <span>Profile</span>
                    </a>
                @endif
                @php $displayActive = request()->routeIs('display.*'); @endphp
                <a href="{{ route('display.show') }}"
                   class="flex items-center gap-3 px-3 py-2 rounded-lg transition {{ $displayActive ? 'bg-white/15 text-white font-semibold border-l-2 border-accent' : 'text-white/75 hover:bg-white/10 hover:text-white' }}">
                    <svg class="w-4 h-4 shrink-0 {{ $displayActive ? 'text-accent' : 'text-white/50' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"/>
                    </svg>
                    <span>Display</span>
                </a>
            </nav>

            {{-- Sidebar Footer: User Profile Card + Sign Out --}}
            <div class="p-4 border-t border-white/10 bg-navy-950/60 shrink-0 space-y-3">
                <a href="{{ route('profile.show') }}" class="flex items-center gap-3 p-2 rounded-xl hover:bg-white/10 transition">
                    @if($user->avatar_path)
                        <img src="{{ route('profile.avatar') }}?v={{ $user->updated_at?->timestamp }}" alt="{{ $user->name }}" class="h-9 w-9 rounded-full object-cover border border-accent shrink-0">
                    @else
                        <span class="inline-flex h-9 w-9 items-center justify-center rounded-full bg-accent/25 border border-accent/60 text-xs font-bold text-white shrink-0">{{ $user->initials() }}</span>
                    @endif
                    <div class="min-w-0 flex-1">
                        <div class="text-sm font-semibold text-white truncate leading-tight">{{ $user->name }}</div>
                        <div class="text-[11px] text-accent-light uppercase tracking-wider truncate">{{ $user->roleLabel() }}</div>
                    </div>
                </a>
                <form method="POST" action="{{ route('logout') }}" onsubmit="window.zsClearPrivate && zsClearPrivate()">
                    @csrf
                    <button type="submit" class="w-full px-3 py-2 rounded-lg border border-white/20 text-white/85 hover:bg-white hover:text-navy-900 text-xs font-semibold transition">
                        Sign out
                    </button>
                </form>
            </div>
        </aside>
        @endif

        {{-- Right Main Workspace Column --}}
        <div class="flex-1 flex flex-col min-w-0">
            <main id="content" tabindex="-1" class="focus:outline-none max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 flex-1">
                @if(($__navCrumb ?? null) && ! $__env->hasSection('hide-crumbs'))
                    <nav aria-label="Breadcrumb" class="mb-2 -mt-1">
                        <ol class="flex flex-wrap items-center gap-1 text-xs text-slate-500">
                            <li class="font-medium">{{ $__navCrumb[0] }}</li>
                            <li aria-hidden="true"><svg class="h-3 w-3 text-slate-300" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M7.2 14.8a.75.75 0 0 1 0-1.06L10.94 10 7.2 6.26a.75.75 0 1 1 1.06-1.06l4.27 4.27a.75.75 0 0 1 0 1.06L8.26 14.8a.75.75 0 0 1-1.06 0Z" clip-rule="evenodd"/></svg></li>
                            <li>
                                @if($__navCrumb[3])
                                    <span aria-current="page" class="font-medium text-slate-600">{{ $__navCrumb[1] }}</span>
                                @else
                                    <a href="{{ $__navCrumb[2] }}" class="font-medium hover:text-navy-900 hover:underline">{{ $__navCrumb[1] }}</a>
                                @endif
                            </li>
                        </ol>
                    </nav>
                @endif
                @if($errors->any())
                    <div data-error-summary role="alert" class="mb-6 flex gap-3 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                        <svg class="mt-0.5 h-5 w-5 shrink-0 text-rose-600" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z"/></svg>
                        <div class="min-w-0">
                            <p class="font-semibold">{{ $errors->count() === 1 ? 'Please fix this and try again:' : 'Please fix these '.$errors->count().' things and try again:' }}</p>
                            <ul class="mt-1 list-disc space-y-0.5 pl-5">
                                @foreach($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                @endif

                @yield('content')
            </main>

            <footer class="border-t border-slate-200/80 bg-white/80 py-3.5 px-4 sm:px-6 lg:px-8">
                <div class="max-w-7xl mx-auto flex flex-col sm:flex-row items-center justify-between gap-2 text-[11px] text-slate-400">
                    <span>© {{ date('Y') }} {{ $__layoutBrand['show_zamsmart_footer'] ? 'ZamSmart Payroll' : ($user->company?->name ?? 'ZamSmart Payroll') }}</span>
                    <nav class="flex flex-wrap items-center justify-center gap-x-3 gap-y-1">
                        <a href="{{ route('legal.terms') }}" class="hover:text-slate-700 transition">Terms</a>
                        <a href="{{ route('legal.privacy') }}" class="hover:text-slate-700 transition">Privacy</a>
                        <a href="{{ route('legal.data-policy') }}" class="hover:text-slate-700 transition">Data</a>
                        <a href="{{ route('legal.cookies') }}" class="hover:text-slate-700 transition">Cookies</a>
                        <a href="{{ route('legal.dpa') }}" class="hover:text-slate-700 transition">DPA</a>
                    </nav>
                </div>
            </footer>
        </div>
    </div>

    @if($user->isEmployerStaff())
        @include('partials.command-palette')
    @else
        @include('partials.portal-tabbar')
    @endif
    @include('partials.ui-feedback')
    @include('partials.pwa')
    @include('partials._password-toggle')
    @include('partials._zambia-inputs')
    @include('partials._bank-branch-picker')
</body>
</html>
