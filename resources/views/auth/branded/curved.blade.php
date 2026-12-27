@php
    $pal = $brand['palette'];
    $greeting = $brand['portal_greeting'] ?: ('Welcome to '.$company->name);
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign in — {{ $company->name }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>body { font-family: {!! $brand['font']['css'] !!}; }</style>
</head>
<body class="min-h-screen flex flex-col lg:flex-row" style="background:{{ $brand['primary'] }};">
    <aside class="lg:w-5/12 px-8 py-12 lg:px-14 flex flex-col justify-between" style="color:{{ $pal['on_primary'] }};">
        <div class="flex items-center gap-3">
            <span class="h-8 w-8 rounded-full inline-flex items-center justify-center font-bold text-sm" style="background:{{ $brand['accent'] }};color:{{ $pal['on_accent'] }};">{{ strtoupper(substr($company->name, 0, 1)) }}</span>
            <span class="text-xl font-bold tracking-tight">{{ $company->name }}</span>
        </div>
        <div class="my-12 lg:my-auto max-w-md space-y-4">
            <span class="inline-block px-3 py-1 rounded-full text-[11px] font-bold uppercase tracking-widest" style="background:rgba(255,255,255,0.14);">Payroll &amp; HR Portal</span>
            <h1 class="text-4xl lg:text-5xl font-bold leading-tight">{{ $greeting }}</h1>
            <p class="text-sm opacity-80 leading-relaxed">Sign in to access your payslips, P9 tax summaries, leave balances, and workplace documents securely.</p>
        </div>
        <p class="text-xs opacity-60">
            @if($brand['support_email']) Support: {{ $brand['support_email'] }} · @endif
            Powered by ZamSmart Payroll
        </p>
    </aside>

    <main class="flex-1 bg-white lg:rounded-l-[2.5rem] flex items-center justify-center px-6 py-12 sm:px-14">
        <div class="w-full max-w-md space-y-6">
            <div>
                <p class="text-xs font-bold uppercase tracking-widest" style="color:{{ $brand['accent'] }};">Curved Portal Sign-In</p>
                <h2 class="mt-2 text-3xl font-bold text-slate-900">Sign in</h2>
                <p class="text-sm text-slate-500 mt-1">Enter your work email and password to continue.</p>
            </div>

            @if($errors->any())
                <div class="border-l-4 border-rose-500 bg-rose-50 px-4 py-3 text-sm text-rose-700">{{ $errors->first() }}</div>
            @endif

            <form method="POST" action="{{ $isPreview ? '#' : route('login.post') }}" @if($isPreview) onsubmit="return false;" @endif class="space-y-4">
                @csrf
                <div>
                    <label for="email" class="block text-xs font-bold uppercase tracking-wide text-slate-600 mb-1.5">Email Address</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email"
                           class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm focus:outline-none"
                           style="--tw-ring-color:{{ $brand['accent'] }};">
                </div>
                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label for="password" class="block text-xs font-bold uppercase tracking-wide text-slate-600">Password</label>
                        <a href="{{ route('password.request') }}" class="text-xs font-semibold hover:underline" style="color:{{ $brand['primary'] }};">Forgot password?</a>
                    </div>
                    <input id="password" name="password" type="password" required autocomplete="current-password"
                           class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm focus:outline-none">
                </div>
                <label class="inline-flex items-center gap-2 text-xs text-slate-600">
                    <input type="checkbox" name="remember" value="1" class="rounded border-slate-300"> Keep me signed in
                </label>
                <button type="submit" class="w-full py-3.5 rounded-xl text-sm font-bold transition"
                        style="background:{{ $brand['primary'] }};color:{{ $pal['on_primary'] }};">
                    Sign in to {{ $company->name }}
                </button>
            </form>
        </div>
    </main>
    @include('partials._password-toggle')
</body>
</html>
