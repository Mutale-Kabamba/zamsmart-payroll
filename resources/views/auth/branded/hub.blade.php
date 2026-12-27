@php
    $pal = $brand['palette'];
    $greeting = $brand['portal_greeting'] ?: 'welcome!';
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
<body class="min-h-screen flex items-center justify-center p-4 sm:p-8" style="background: {{ $brand['primary'] }};">
    <div class="w-full max-w-5xl bg-white overflow-hidden grid grid-cols-1 lg:grid-cols-2 border border-white/15">

        {{-- Left: Crisp Executive Form with Stacked Left-Striped Inputs (Image 2 inspiration) --}}
        <main class="p-8 sm:p-14 flex flex-col justify-between bg-white min-h-[520px]">
            @php $hubLoginLogo = \App\Support\CompanyBrand::logoUrl($company, 'light'); @endphp
            <div class="flex items-center gap-2.5">
                @if($hubLoginLogo)
                    <img src="{{ $hubLoginLogo }}" alt="{{ $company->name }}" class="h-9 max-w-[180px] object-contain">
                @else
                    <span class="h-7 w-7 inline-flex items-center justify-center font-extrabold text-xs text-white" style="background: {{ $brand['primary'] }};">{{ strtoupper(substr($company->name, 0, 1)) }}</span>
                    <span class="text-sm font-extrabold tracking-tight text-slate-800">{{ $company->name }}</span>
                @endif
            </div>

            <div class="my-10 space-y-6 max-w-sm">
                <div>
                    <h1 class="text-4xl font-light leading-none" style="color: {{ $brand['primary'] }};">Hello,</h1>
                    <h2 class="text-4xl font-extrabold leading-tight mt-1" style="color: {{ $brand['primary'] }};">{{ $greeting }}</h2>
                </div>

                @if($isPreview)
                    <div class="bg-amber-50 border border-amber-200 px-3.5 py-2 text-xs text-amber-800">
                        Preview mode — sign-in is disabled here. Use your live <strong>/login/{{ $company->brand_slug ?: 'your-company' }}</strong> URL to sign in.
                    </div>
                @endif

                @if($errors->any())
                    <div class="border-l-4 border-rose-500 bg-rose-50 px-3.5 py-2.5 text-xs text-rose-700">{{ $errors->first() }}</div>
                @endif

                <form method="POST" action="{{ $isPreview ? '#' : route('login.branded.post', $company->brand_slug) }}" @if($isPreview) onsubmit="return false;" @endif class="space-y-4">
                    @csrf
                    <div class="border border-slate-200 divide-y divide-slate-200" style="border-left: 4px solid {{ $brand['accent'] }};">
                        <div class="px-3.5 py-2.5">
                            <label for="email" class="block text-[10px] font-bold uppercase tracking-wider text-slate-400">Email address</label>
                            <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email" placeholder="name@company.co.zm"
                                   class="w-full text-sm text-slate-900 placeholder-slate-300 focus:outline-none pt-0.5">
                        </div>
                        <div class="px-3.5 py-2.5">
                            <label for="password" class="block text-[10px] font-bold uppercase tracking-wider text-slate-400">Password</label>
                            <input id="password" name="password" type="password" required autocomplete="current-password" placeholder="••••••••"
                                   class="w-full text-sm text-slate-900 placeholder-slate-300 focus:outline-none pt-0.5">
                        </div>
                    </div>

                    <div class="flex items-center justify-between text-xs">
                        <label class="inline-flex items-center gap-2 text-slate-500 cursor-pointer">
                            <input type="checkbox" name="remember" value="1" class="border-slate-300"> Remember me
                        </label>
                        <a href="{{ route('password.request') }}" class="text-slate-500 hover:underline font-semibold">Forgot password?</a>
                    </div>

                    <div class="grid grid-cols-2 gap-3 pt-1">
                        <button type="submit" class="py-2.5 text-xs font-bold uppercase tracking-wider transition"
                                style="background: {{ $brand['accent'] }}; color: {{ $pal['on_accent'] }};">
                            Login
                        </button>
                        <a href="{{ route('password.request') }}" class="py-2.5 text-xs font-bold uppercase tracking-wider text-center border transition hover:bg-slate-50"
                           style="border-color: {{ $brand['primary'] }}; color: {{ $brand['primary'] }};">
                            Reset Access
                        </a>
                    </div>
                </form>
            </div>

            <div class="text-[11px] text-slate-400 flex items-center justify-between gap-2">
                <span>{{ $brand['support_email'] ? 'Help: '.$brand['support_email'] : 'Employee & Payroll Hub' }}</span>
                @if(!$isPreview)
                    <a href="{{ route('login', ['standard' => 1]) }}" class="font-semibold text-slate-500 hover:underline">Standard login</a>
                @else
                    <span>ZamSmart</span>
                @endif
            </div>
        </main>

        {{-- Right: Geometric Diagonal Planes & Circles Artwork --}}
        <aside class="hidden lg:block relative overflow-hidden" style="background: {{ $brand['primary'] }};">
            <svg class="absolute inset-0 w-full h-full" viewBox="0 0 500 600" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
                <rect width="500" height="600" fill="{{ $brand['primary'] }}" />
                <polygon points="0,0 500,320 500,0" fill="{{ $brand['accent'] }}" opacity="0.35" />
                <polygon points="0,600 500,180 500,600" fill="{{ $brand['accent'] }}" opacity="0.22" />
                <circle cx="155" cy="145" r="145" fill="{{ $brand['accent'] }}" opacity="0.88" />
                <circle cx="385" cy="465" r="130" fill="{{ $brand['accent'] }}" opacity="0.38" />
                <polygon points="150,0 240,260 40,260" fill="#ffffff" opacity="0.10" />
            </svg>
            <div class="relative z-10 h-full p-10 flex flex-col justify-end text-white">
                <p class="text-xs font-bold uppercase tracking-widest opacity-80">HR &amp; Payroll Hub</p>
                <p class="text-2xl font-bold mt-2 leading-snug max-w-xs">
                    {{ $brand['show_zamsmart_footer'] ? $brand['slogan'] : ($brand['footer_text'] ?: 'Simple, compliant payroll for your team.') }}
                </p>
            </div>
        </aside>
    </div>
    @include('partials._password-toggle')
</body>
</html>
