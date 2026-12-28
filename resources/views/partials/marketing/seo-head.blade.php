@php
    // yieldContent() returns already-escaped text; decode once so {{ }} below doesn't double-escape (&amp;amp;).
    $seoTitle = html_entity_decode(trim($__env->yieldContent('title', cms('home.meta_title'))), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $seoDescription = html_entity_decode(trim($__env->yieldContent('description', cms('home.meta_description'))), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $seoCanonical = url()->current();
    $seoSiteUrl = url('/');

    $graph = [
        [
            '@type' => 'Organization',
            '@id' => $seoSiteUrl.'#organization',
            'name' => 'ZamSmart Payroll',
            'url' => $seoSiteUrl,
            'email' => 'zamsmartpayroll@gmail.com',
            'telephone' => '+260772640546',
            'address' => [
                '@type' => 'PostalAddress',
                'streetAddress' => 'Cairo Road Business District',
                'addressLocality' => 'Lusaka',
                'addressRegion' => 'Lusaka Province',
                'addressCountry' => 'ZM',
            ],
            'areaServed' => \App\Support\ZambiaPlaces::schemaAreaServed(),
            'contactPoint' => [
                '@type' => 'ContactPoint',
                'contactType' => 'customer support',
                'telephone' => '+260772640546',
                'email' => 'zamsmartpayroll@gmail.com',
                'areaServed' => 'ZM',
                'availableLanguage' => ['English'],
            ],
        ],
        [
            '@type' => 'WebSite',
            '@id' => $seoSiteUrl.'#website',
            'url' => $seoSiteUrl,
            'name' => 'ZamSmart Payroll',
            'inLanguage' => 'en-ZM',
            'publisher' => ['@id' => $seoSiteUrl.'#organization'],
        ],
        [
            '@type' => 'SoftwareApplication',
            '@id' => $seoSiteUrl.'#software',
            'name' => 'ZamSmart Payroll',
            'applicationCategory' => 'BusinessApplication',
            'operatingSystem' => 'Web',
            'url' => $seoSiteUrl,
            'description' => $seoDescription,
            'provider' => ['@id' => $seoSiteUrl.'#organization'],
            'areaServed' => \App\Support\ZambiaPlaces::schemaAreaServed(false),
            'currenciesAccepted' => 'ZMW',
            'featureList' => [
                'Automated ZRA PAYE progressive tax calculation',
                'NAPSA (5% employee / 5% employer) with statutory ceiling',
                'NHIMA (1% employee / 1% employer) calculation',
                'Skills Development Levy (SDL) and WCFCB tracking',
                'Employment Code Act No. 3 of 2019 gratuity, exit settlement, and per-org leave rates',
                'Ask ZamSmart assistant and 0–100 pre-flight payroll health score',
                'Smart anomaly checks and Gross-Up (Net to Gross) salary calculator',
                'Direct WhatsApp PDF payslips, OTP bank-change verification, approval alerts, and Email dispatch',
                'Employee-set PDF unlock code encryption for payslips, P9s, and employment verification letters',
                'Employee Self-Onboarding links, Self-Service Portal, and HR document compliance vault',
                'Bank of Zambia 17-bank & branch auto-fill with Airtel, MTN, and Zamtel MoMo detection',
                'Multi-tenant employer isolation with zero-visibility Super Admin governance',
            ],
        ],
    ];
@endphp

<meta name="robots" content="@yield('robots', 'index, follow, max-snippet:-1, max-image-preview:large, max-video-preview:-1')">
<link rel="canonical" href="@yield('canonical', $seoCanonical)">
<meta name="theme-color" content="#05214f">
<meta name="author" content="ZamSmart Payroll">

{{-- Open Graph --}}
<meta property="og:type" content="@yield('og_type', 'website')">
<meta property="og:site_name" content="ZamSmart Payroll">
<meta property="og:locale" content="en_ZM">
{{-- Icons --}}
<link rel="icon" href="/favicon.ico" sizes="any">
<link rel="icon" type="image/png" sizes="192x192" href="/icons/icon-192.png">
<link rel="apple-touch-icon" href="/icons/apple-touch-icon.png">

<meta property="og:title" content="{{ $seoTitle }}">
<meta property="og:description" content="{{ $seoDescription }}">
<meta property="og:url" content="@yield('canonical', $seoCanonical)">
<meta property="og:image" content="@yield('og_image', asset('img/og-default.png'))">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">

{{-- Twitter / X Cards --}}
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="{{ $seoTitle }}">
<meta name="twitter:description" content="{{ $seoDescription }}">
<meta name="twitter:image" content="@yield('og_image', asset('img/og-default.png'))">

{{-- Geographic / Local SEO: head office in Lusaka, serving every province and district of Zambia --}}
<meta name="geo.region" content="ZM-09">
<meta name="geo.placename" content="Lusaka, Zambia">
<meta name="geo.position" content="-15.4167;28.2833">
<meta name="ICBM" content="-15.4167, 28.2833">

{{-- Discovery for Search Engines & LLMs --}}
<link rel="sitemap" type="application/xml" title="Sitemap" href="{{ url('/sitemap.xml') }}">
<link rel="alternate" type="text/plain" title="LLMs.txt" href="{{ url('/llms.txt') }}">

{{-- Structured Data (JSON-LD) --}}
<script type="application/ld+json">{!! json_encode([chr(64).'context' => 'https://schema.org', chr(64).'graph' => $graph], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
@stack('schema')
