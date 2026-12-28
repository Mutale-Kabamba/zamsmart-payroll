@php
    $pal = $brand['palette'];
    $theme = in_array($brand['portal_theme'], ['curved', 'hub', 'minimal'], true) ? $brand['portal_theme'] : 'default';
    $darkLogo = \App\Support\CompanyBrand::logoUrl($company, 'dark');
    $lightLogo = \App\Support\CompanyBrand::logoUrl($company, 'light');
    $isMinimalDark = $theme === 'minimal';
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Two-factor verification — {{ $company->name }}</title>
    @include('partials.frontend-assets', ['alpine' => true])
    <style>
        body { font-family: {!! $brand['font']['css'] !!}; }
        [x-cloak] { display: none !important; }
    </style>
</head>
@if($isMinimalDark)
<body class="min-h-[100dvh] w-full max-w-full overflow-x-hidden grid grid-cols-1 lg:grid-cols-2 bg-[#16181d] text-white" style="overscroll-behavior:none;">
    <main class="px-8 py-10 sm:px-14 flex flex-col justify-between bg-[#16181d]">
        <div class="flex items-center gap-2.5">
            @if($darkLogo)
                <img src="{{ $darkLogo }}" alt="{{ $company->name }}" class="h-8 max-w-[160px] object-contain">
            @else
                <span class="h-7 w-7 rounded-md inline-flex items-center justify-center font-bold text-xs"
                      style="background: {{ $brand['accent'] }}; color: {{ $pal['on_accent'] }};">{{ strtoupper(substr($company->name, 0, 1)) }}</span>
                <span class="text-sm font-bold tracking-tight text-white">{{ $company->name }}</span>
            @endif
        </div>

        <div class="my-12 max-w-md w-full mx-auto rounded-2xl border border-white/10 bg-[#1f2229] p-8 sm:p-10 space-y-6" x-data="{ recovery: false }">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-widest opacity-70" style="color: {{ $brand['accent'] }};">Two-factor verification</p>
                <h1 class="text-2xl font-bold tracking-tight text-white mt-1">Enter your code</h1>
                <p class="text-xs text-slate-400 mt-1.5" x-show="!recovery">Open your authenticator app and enter the 6-digit code for {{ $company->name }}.</p>
                <p class="text-xs text-slate-400 mt-1.5" x-show="recovery" x-cloak>Enter one of your saved recovery codes. Each code works once.</p>
            </div>

            @if($errors->any())
                <div class="border-l-4 border-rose-500 bg-rose-500/10 px-3.5 py-2.5 text-xs text-rose-300" role="alert">{{ $errors->first() }}</div>
            @endif

            <form method="POST" action="{{ route('two-factor.verify') }}" class="space-y-4">
                @csrf
                <div>
                    <label for="code" class="block text-xs font-semibold text-slate-300 mb-1.5" x-text="recovery ? 'Recovery code' : 'Authentication code'">Authentication code</label>
                    <input id="code" name="code" required autofocus autocomplete="one-time-code" :inputmode="recovery ? 'text' : 'numeric'" maxlength="20"
                           :placeholder="recovery ? 'xxxxx-xxxxx' : '123 456'"
                           class="w-full rounded-lg border border-white/15 bg-[#16181d] px-4 py-3 text-lg tracking-widest text-white placeholder-slate-500 focus:outline-none focus:border-white/40">
                </div>
                <button type="submit" class="w-full py-3 rounded-lg text-sm font-bold transition"
                        style="background: {{ $brand['accent'] }}; color: {{ $pal['on_accent'] }};">
                    Verify and sign in
                </button>
            </form>

            <div class="flex items-center justify-between text-xs pt-1">
                <button type="button" @click="recovery = !recovery" class="text-slate-400 hover:text-white transition">
                    <span x-show="!recovery">Use recovery code</span>
                    <span x-show="recovery" x-cloak>Use authenticator app</span>
                </button>
                <a href="{{ $backUrl }}" class="font-semibold hover:underline" style="color: {{ $brand['accent'] }};">← Back to sign in</a>
            </div>
        </div>

        <div class="text-[11px] text-slate-500">
            {{ $brand['support_email'] ? 'Support: '.$brand['support_email'] : 'Protected by two-factor authentication' }}
        </div>
    </main>

    <aside class="hidden lg:flex flex-col justify-center px-16 relative overflow-hidden"
           style="background: {{ $brand['accent'] }}; color: {{ $pal['on_accent'] }};">
        <div class="relative z-10 max-w-md space-y-4">
            <p class="text-[11px] font-bold uppercase tracking-[0.25em] opacity-75">Security Check</p>
            <h2 class="text-5xl font-bold tracking-tight leading-tight">One more step.</h2>
            <p class="text-sm opacity-80 pt-2 max-w-xs leading-relaxed">
                Your payroll and personal information remain protected with two-factor authentication.
            </p>
        </div>
    </aside>
</body>
@else
<body class="min-h-[100dvh] w-full max-w-full overflow-x-hidden flex items-stretch sm:items-center justify-center p-0 sm:p-8" style="overscroll-behavior:none;background: {{ $theme === 'hub' ? $brand['primary'] : '#eef2f8' }};">
    <div class="w-full max-w-4xl bg-white {{ $theme === 'curved' ? 'rounded-2xl' : 'rounded-xl' }} overflow-hidden grid grid-cols-1 lg:grid-cols-2 border border-slate-200">
        {{-- Brand Side Panel --}}
        <aside class="relative overflow-hidden p-10 flex flex-col justify-between min-h-[260px] lg:min-h-[460px]"
               style="background: {{ $brand['primary'] }}; color: {{ $pal['on_primary'] }};">
            <div class="relative z-10 flex items-center gap-3">
                @if($darkLogo)
                    <img src="{{ $darkLogo }}" alt="{{ $company->name }}" class="h-9 max-w-[180px] object-contain">
                @else
                    <span class="h-9 w-9 {{ $theme === 'curved' ? 'rounded-full' : 'rounded-lg' }} inline-flex items-center justify-center font-bold text-sm"
                          style="background: {{ $brand['accent'] }}; color: {{ $pal['on_accent'] }};">{{ strtoupper(substr($company->name, 0, 1)) }}</span>
                    <span class="text-sm font-bold uppercase tracking-widest">{{ $company->name }}</span>
                @endif
            </div>

            <div class="relative z-10 my-auto space-y-3 py-8">
                <p class="text-xs font-bold uppercase tracking-widest opacity-80">Security Check</p>
                <h1 class="text-3xl sm:text-4xl font-extrabold tracking-tight leading-tight">One more step.</h1>
                <p class="text-sm opacity-80 leading-relaxed max-w-xs">
                    Your account is protected with two-factor authentication so payroll and personal data stay safe.
                </p>
            </div>

            <div class="relative z-10 text-[11px] opacity-70">
                {{ $brand['support_email'] ? 'Helpdesk: '.$brand['support_email'] : $company->name }}
            </div>
        </aside>

        {{-- Code Form --}}
        <main class="p-8 sm:p-12 flex flex-col justify-center bg-white" x-data="{ recovery: false }">
            <div class="w-full max-w-sm mx-auto space-y-5">
                <div>
                    <a href="{{ $backUrl }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-500 hover:underline">← Back to sign in</a>
                    <p class="mt-5 text-[11px] font-bold uppercase tracking-widest" style="color: {{ $brand['accent'] }};">Two-factor sign-in</p>
                    <h2 class="text-2xl font-bold mt-1" style="color: {{ $brand['primary'] }};">Enter your code</h2>
                    <p class="text-xs text-slate-500 mt-1.5" x-show="!recovery">Open your authenticator app and enter the 6-digit code for {{ $company->name }}.</p>
                    <p class="text-xs text-slate-500 mt-1.5" x-show="recovery" x-cloak>Enter one of the recovery codes you saved. Each code works once.</p>
                </div>

                @if($errors->any())
                    <div class="border-l-4 border-rose-500 bg-rose-50 px-3.5 py-2.5 text-xs text-rose-700" role="alert">{{ $errors->first() }}</div>
                @endif

                <form method="POST" action="{{ route('two-factor.verify') }}" class="space-y-4">
                    @csrf
                    <div>
                        <label for="code" class="block text-xs font-semibold text-slate-700 mb-1.5" x-text="recovery ? 'Recovery code' : 'Authentication code'">Authentication code</label>
                        <input id="code" name="code" required autofocus autocomplete="one-time-code" :inputmode="recovery ? 'text' : 'numeric'" maxlength="20"
                               :placeholder="recovery ? 'xxxxx-xxxxx' : '123 456'"
                               class="w-full border border-slate-300 {{ $theme === 'curved' ? 'rounded-lg bg-slate-50' : 'rounded-md bg-white' }} px-4 py-3 text-lg tracking-widest text-slate-900 focus:outline-none focus:border-slate-500">
                    </div>
                    <button type="submit"
                            class="w-full py-3 {{ $theme === 'curved' ? 'rounded-full uppercase tracking-wider' : 'rounded-lg' }} text-sm font-bold transition"
                            style="background: {{ $theme === 'hub' ? $brand['accent'] : $brand['primary'] }}; color: {{ $theme === 'hub' ? $pal['on_accent'] : $pal['on_primary'] }};">
                        Verify and sign in
                    </button>
                </form>

                <button type="button" @click="recovery = !recovery" class="text-xs font-semibold text-slate-500 hover:underline">
                    <span x-show="!recovery">Lost your phone? Use a recovery code</span>
                    <span x-show="recovery" x-cloak>Use the authenticator app instead</span>
                </button>
            </div>
        </main>
    </div>
</body>
@endif
</html>
