@php
    $pal = $brand['palette'];
    $greeting = $brand['portal_greeting'] ?: 'WELCOME BACK';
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
<body class="min-h-screen bg-[#eef2f8] flex items-center justify-center p-4 sm:p-8">
    <div class="w-full max-w-5xl bg-white rounded-2xl overflow-hidden grid grid-cols-1 lg:grid-cols-2 border border-slate-200">

        {{-- Left: Geometric Wave & Grid Brand Panel (Image 1 inspiration) --}}
        <aside class="relative overflow-hidden p-10 sm:p-12 flex flex-col justify-between min-h-[340px] lg:min-h-[560px]"
               style="background: {{ $brand['primary'] }}; color: {{ $pal['on_primary'] }};">
            {{-- Pure crisp SVG geometric wave + subtle grid overlay --}}
            <svg class="absolute inset-0 w-full h-full opacity-25 pointer-events-none" viewBox="0 0 500 600" preserveAspectRatio="none" aria-hidden="true">
                <defs>
                    <pattern id="grid" width="44" height="44" patternUnits="userSpaceOnUse">
                        <path d="M 44 0 L 0 0 0 44" fill="none" stroke="currentColor" stroke-width="0.6" opacity="0.5"/>
                    </pattern>
                </defs>
                <rect width="500" height="600" fill="url(#grid)" />
                <path d="M0,120 C120,40 240,180 380,90 C440,55 480,95 500,80 L500,0 L0,0 Z" fill="{{ $brand['accent'] }}" opacity="0.55"/>
                <path d="M0,510 C130,450 280,560 400,480 C455,445 485,465 500,455 L500,600 L0,600 Z" fill="{{ $brand['accent'] }}" opacity="0.45"/>
                <circle cx="385" cy="95" r="24" fill="none" stroke="currentColor" stroke-width="2" opacity="0.6"/>
                <circle cx="85" cy="490" r="14" fill="currentColor" opacity="0.35"/>
                <circle cx="430" cy="420" r="7" fill="currentColor" opacity="0.5"/>
            </svg>

            @php $curvedLoginLogo = \App\Support\CompanyBrand::logoUrl($company, 'dark'); @endphp
            <div class="relative z-10 flex items-center gap-3">
                @if($curvedLoginLogo)
                    <img src="{{ $curvedLoginLogo }}" alt="{{ $company->name }}" class="h-9 max-w-[180px] object-contain">
                @else
                    <span class="h-9 w-9 rounded-full inline-flex items-center justify-center font-bold text-sm border border-white/40"
                          style="background: {{ $brand['accent'] }}; color: {{ $pal['on_accent'] }};">{{ strtoupper(substr($company->name, 0, 1)) }}</span>
                    <span class="text-sm font-bold uppercase tracking-widest">{{ $company->name }}</span>
                @endif
            </div>

            <div class="relative z-10 my-auto text-center px-2 space-y-4">
                <p class="text-sm font-semibold opacity-90">Nice to see you again</p>
                <h1 class="text-4xl sm:text-5xl font-extrabold tracking-tight leading-tight">{{ $greeting }}</h1>
                <div class="mx-auto w-12 h-1 rounded-full" style="background: {{ $brand['accent'] }};"></div>
                <p class="text-xs sm:text-sm opacity-80 max-w-xs mx-auto leading-relaxed">
                    Access your payslips, P9 tax summaries, leave balances, and workplace documents securely.
                </p>
            </div>

            <div class="relative z-10 text-center text-[11px] opacity-65">
                @if($brand['support_email']) Helpdesk: {{ $brand['support_email'] }} · @endif
                Powered by ZamSmart Payroll
            </div>
        </aside>

        {{-- Right: Clean White Login Sheet with Left-Accented Inputs & Pill CTA --}}
        <main class="p-8 sm:p-14 flex flex-col justify-center bg-white">
            <div class="w-full max-w-sm mx-auto space-y-6">
                <div class="text-center">
                    <h2 class="text-2xl font-bold" style="color: {{ $brand['primary'] }};">Login Account</h2>
                    <p class="text-xs text-slate-400 mt-1.5 leading-relaxed">Enter your company email address and password to sign in to your workspace.</p>
                </div>

                @if($isPreview)
                    <div class="bg-amber-50 border border-amber-200 rounded-lg px-3.5 py-2 text-xs text-amber-800 text-center">
                        Preview mode — sign-in is disabled here. Use your live <strong>/login/{{ $company->brand_slug ?: 'your-company' }}</strong> URL to sign in.
                    </div>
                @endif

                @if($errors->any())
                    <div class="border-l-4 border-rose-500 bg-rose-50 px-3.5 py-2.5 text-xs text-rose-700">{{ $errors->first() }}</div>
                @endif

                <form method="POST" action="{{ $isPreview ? '#' : route('login.branded.post', $company->brand_slug) }}" @if($isPreview) onsubmit="return false;" @endif class="space-y-4">
                    @csrf
                    <div>
                        <label for="email" class="sr-only">Email Address</label>
                        <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email" placeholder="Email ID"
                               class="w-full bg-slate-100 px-4 py-3 text-sm text-slate-900 placeholder-slate-400 focus:outline-none focus:bg-slate-50"
                               style="border-left: 3px solid {{ $brand['primary'] }};">
                    </div>
                    <div>
                        <label for="password" class="sr-only">Password</label>
                        <input id="password" name="password" type="password" required autocomplete="current-password" placeholder="Password"
                               class="w-full bg-slate-100 px-4 py-3 text-sm text-slate-900 placeholder-slate-400 focus:outline-none focus:bg-slate-50"
                               style="border-left: 3px solid {{ $brand['primary'] }};">
                    </div>

                    <div class="flex items-center justify-between text-xs pt-1">
                        <label class="inline-flex items-center gap-2 text-slate-600 cursor-pointer">
                            <input type="checkbox" name="remember" value="1" class="rounded border-slate-300"> Keep me signed in
                        </label>
                        <a href="{{ route('password.request') }}" class="font-semibold hover:underline" style="color: {{ $brand['primary'] }};">Forgot password?</a>
                    </div>

                    <button type="submit" class="w-full py-3.5 rounded-full text-sm font-bold uppercase tracking-wider transition"
                            style="background: {{ $brand['primary'] }}; color: {{ $pal['on_primary'] }};">
                        Sign In
                    </button>
                </form>

                @if(!$isPreview)
                    <p class="text-center text-[11px] text-slate-400">
                        Different company? <a href="{{ route('login', ['standard' => 1]) }}" class="font-semibold text-slate-600 hover:underline">Use standard ZamSmart login</a>
                    </p>
                @endif
            </div>
        </main>
    </div>
    @include('partials._password-toggle')
</body>
</html>
