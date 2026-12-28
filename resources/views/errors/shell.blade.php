{{--
    Branded error page used by every errors/*.blade.php. Deliberately standalone: no database,
    CMS, nav or session lookups, so it still renders when the error *is* the database.
--}}
@php
    $code = isset($exception) && method_exists($exception, 'getStatusCode') ? $exception->getStatusCode() : 500;
    $copy = [
        401 => ['Please sign in', 'You need to be signed in to view this page.'],
        402 => ['Payment required', 'This feature needs an active subscription.'],
        403 => ['You don\'t have access to this page', 'Your account doesn\'t have permission to open this page.'],
        404 => ['Page not found', 'The page you\'re looking for doesn\'t exist or has moved.'],
        405 => ['This page can\'t be opened that way', 'Please go back and use the links or buttons on the page.'],
        419 => ['Your session expired', 'For your security the form timed out. Go back, refresh the page and try again.'],
        429 => ['Too many requests', 'Please wait a minute and try again.'],
        500 => ['Something went wrong on our side', 'We\'ve been notified. Please try again in a few minutes.'],
        503 => ['We\'ll be right back', 'ZamSmart Payroll is being updated. Please try again shortly.'],
    ];
    [$title, $message] = $copy[$code] ?? ($code >= 500 ? $copy[500] : ['Something isn\'t right', 'We couldn\'t complete that request.']);
    // abort(403, '...') messages in this app are written for users; show them. Never for 5xx.
    if ($code === 403 && isset($exception) && trim((string) $exception->getMessage()) !== '') {
        $message = $exception->getMessage();
    }
    $signedIn = rescue(fn () => auth()->check(), false, false);
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $title }} — ZamSmart Payroll</title>
    <link rel="icon" href="/favicon.ico" sizes="any">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Titillium+Web:wght@400;600;700&display=swap" rel="stylesheet">
    @include('partials.frontend-assets')
</head>
<body class="zs-ink min-h-screen bg-gradient-to-br from-navy-900 via-navy-700 to-navy-950 font-sans text-slate-800 antialiased">
    <main id="content" class="flex min-h-screen items-center justify-center px-6 py-12">
        <div class="w-full max-w-lg">
            {{-- The logo's wordmark is white, so it sits on the navy background, not the card. --}}
            <a href="{{ url('/') }}" class="mb-6 inline-block">
                <img src="/img/Zamlogo.png" alt="ZamSmart Payroll" class="h-9 w-auto">
            </a>
        <div class="bg-white p-8 sm:p-10 shadow-2xl">
            <p class="text-sm font-semibold uppercase tracking-widest text-accent">Error {{ $code }}</p>
            <h1 class="mt-2 text-3xl font-bold leading-tight text-navy-900">{{ $title }}</h1>
            <p class="mt-4 text-base leading-relaxed text-slate-600">{{ $message }}</p>
            <div class="mt-8 flex flex-wrap gap-3">
                <a href="{{ url('/') }}" class="bg-navy-900 px-5 py-2.5 text-sm font-semibold text-white hover:bg-navy-700 focus:outline focus:outline-2 focus:outline-offset-2 focus:outline-accent">{{ $signedIn ? 'Go to my dashboard' : 'Go to homepage' }}</a>
                @unless($signedIn)
                    <a href="{{ url('/login') }}" class="border-2 border-navy-900 px-5 py-2 text-sm font-semibold text-navy-900 hover:bg-slate-50 focus:outline focus:outline-2 focus:outline-offset-2 focus:outline-accent">Sign in</a>
                @endunless
                <a href="{{ url('/contact') }}" class="px-2 py-2.5 text-sm font-semibold text-accent underline-offset-4 hover:underline">Contact support</a>
            </div>
        </div>
        </div>
    </main>
</body>
</html>
