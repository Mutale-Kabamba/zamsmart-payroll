@php
    $pal = $brand['palette'];
    $greeting = $brand['portal_greeting'] ?: "Back to\nwhat's next.";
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
<body class="min-h-screen grid grid-cols-1 lg:grid-cols-2 bg-[#16181d] text-white">

    {{-- Left: Sleek Dark Editorial Sign-In Panel (Image 5 inspiration) --}}
    <main class="px-8 py-10 sm:px-14 flex flex-col justify-between bg-[#16181d]">
        @php $minimalLoginLogo = \App\Support\CompanyBrand::logoUrl($company, 'dark'); @endphp
        <div class="flex items-center gap-2.5">
            @if($minimalLoginLogo)
                <img src="{{ $minimalLoginLogo }}" alt="{{ $company->name }}" class="h-8 max-w-[180px] object-contain">
            @else
                <span class="h-7 w-7 rounded-md inline-flex items-center justify-center font-bold text-xs"
                      style="background: {{ $brand['accent'] }}; color: {{ $pal['on_accent'] }};">{{ strtoupper(substr($company->name, 0, 1)) }}</span>
                <span class="text-sm font-bold tracking-tight text-white">{{ $company->name }}</span>
            @endif
        </div>

        <div class="my-12 max-w-md w-full mx-auto rounded-2xl border border-white/10 bg-[#1f2229] p-8 sm:p-10 space-y-6">
            <div>
                <h1 class="text-3xl font-bold tracking-tight text-white">Welcome back</h1>
                <p class="text-xs text-slate-400 mt-1">Sign in to continue to your account.</p>
            </div>

            @if($isPreview)
                <div class="bg-amber-500/10 border border-amber-400/30 rounded-lg px-3.5 py-2 text-xs text-amber-200 text-center">
                    Preview mode — sign-in is disabled here. Use your live <strong>/login/{{ $company->brand_slug ?: 'your-company' }}</strong> URL to sign in.
                </div>
            @endif

            @if($errors->any())
                <div class="border-l-4 border-rose-500 bg-rose-500/10 px-3.5 py-2.5 text-xs text-rose-300">{{ $errors->first() }}</div>
            @endif

            <form method="POST" action="{{ $isPreview ? '#' : route('login.branded.post', $company->brand_slug) }}" @if($isPreview) onsubmit="return false;" @endif class="space-y-4">
                @csrf
                <div>
                    <label for="email" class="block text-xs font-semibold text-slate-300 mb-1.5">Email address</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email" placeholder="you@company.co.zm"
                           class="w-full rounded-lg border border-white/15 bg-[#16181d] px-4 py-2.5 text-sm text-white placeholder-slate-500 focus:outline-none focus:border-white/40">
                </div>
                <div>
                    <label for="password" class="block text-xs font-semibold text-slate-300 mb-1.5">Password</label>
                    <input id="password" name="password" type="password" required autocomplete="current-password" placeholder="Enter your password"
                           class="w-full rounded-lg border border-white/15 bg-[#16181d] px-4 py-2.5 text-sm text-white placeholder-slate-500 focus:outline-none focus:border-white/40">
                </div>

                <div class="flex items-center justify-between text-xs pt-1">
                    <label class="inline-flex items-center gap-2 text-slate-400 cursor-pointer">
                        <input type="checkbox" name="remember" value="1" class="rounded border-white/20 bg-transparent"> Remember me
                    </label>
                    <a href="{{ route('password.request') }}" class="font-semibold hover:underline" style="color: {{ $brand['accent'] }};">Forgot password?</a>
                </div>

                <button type="submit" class="w-full py-3 rounded-lg text-sm font-bold transition"
                        style="background: {{ $brand['accent'] }}; color: {{ $pal['on_accent'] }};">
                    Sign in
                </button>
            </form>

            @if(!$isPreview)
                <p class="text-center text-[11px] text-slate-400">
                    Different company? <a href="{{ route('login', ['standard' => 1]) }}" class="font-semibold text-slate-200 hover:underline">Use standard ZamSmart login</a>
                </p>
            @endif
        </div>

        <div class="flex items-center justify-between text-[11px] text-slate-500">
            <span>{{ $brand['support_email'] ? 'Support: '.$brand['support_email'] : 'Powered by ZamSmart Payroll' }}</span>
            <div class="flex gap-4">
                <a href="{{ route('legal.privacy') }}" class="hover:text-slate-300">Privacy policy</a>
                <a href="{{ route('legal.terms') }}" class="hover:text-slate-300">Terms</a>
            </div>
        </div>
    </main>

    {{-- Right: Bold Full-Height Accent Editorial Panel --}}
    <aside class="hidden lg:flex flex-col justify-center px-16 relative overflow-hidden"
           style="background: {{ $brand['accent'] }}; color: {{ $pal['on_accent'] }};">
        <svg class="absolute inset-0 w-full h-full opacity-15 pointer-events-none" viewBox="0 0 500 600" preserveAspectRatio="none" aria-hidden="true">
            <polygon points="180,0 500,0 320,600 0,600" fill="#ffffff"/>
            <polygon points="340,0 500,0 500,420" fill="#000000" opacity="0.25"/>
        </svg>
        <div class="relative z-10 max-w-md space-y-4">
            <p class="text-[11px] font-bold uppercase tracking-[0.25em] opacity-75">Your Space. Your Pace.</p>
            <h2 class="text-6xl font-bold tracking-tight leading-[1.02] whitespace-pre-line">{{ $greeting }}</h2>
            <p class="text-sm opacity-80 pt-3 max-w-xs leading-relaxed">
                Payslips, tax certificates, leave balances, and team approvals in one refined workspace.
            </p>
        </div>
    </aside>
    @include('partials._password-toggle')
</body>
</html>
