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
<body class="min-h-screen bg-slate-100 flex items-center justify-center p-4 sm:p-8">
    <div class="w-full max-w-4xl bg-white border border-slate-200 rounded-3xl overflow-hidden grid grid-cols-1 md:grid-cols-2">
        {{-- Left: Clean Minimal Form --}}
        <div class="p-8 sm:p-12 flex flex-col justify-center space-y-6">
            <div class="flex items-center gap-2.5">
                <span class="h-8 w-8 rounded-xl inline-flex items-center justify-center font-bold text-sm" style="background:{{ $brand['accent'] }};color:{{ $pal['on_accent'] }};">{{ strtoupper(substr($company->name, 0, 1)) }}</span>
                <span class="text-lg font-bold text-slate-900">{{ $company->name }}</span>
            </div>

            <div>
                <h1 class="text-2xl font-bold text-slate-900">Sign in</h1>
                <p class="text-xs text-slate-500 mt-1">Access your employee &amp; payroll workspace.</p>
            </div>

            @if($errors->any())
                <div class="border-l-4 border-rose-500 bg-rose-50 px-3 py-2 text-xs text-rose-700">{{ $errors->first() }}</div>
            @endif

            <form method="POST" action="{{ $isPreview ? '#' : route('login.post') }}" @if($isPreview) onsubmit="return false;" @endif class="space-y-4">
                @csrf
                <div>
                    <label for="email" class="block text-xs font-semibold text-slate-600 mb-1">Email</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email"
                           class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-sm focus:bg-white focus:outline-none">
                </div>
                <div>
                    <div class="flex items-center justify-between mb-1">
                        <label for="password" class="block text-xs font-semibold text-slate-600">Password</label>
                        <a href="{{ route('password.request') }}" class="text-xs font-semibold hover:underline" style="color:{{ $brand['primary'] }};">Forgot?</a>
                    </div>
                    <input id="password" name="password" type="password" required autocomplete="current-password"
                           class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-sm focus:bg-white focus:outline-none">
                </div>
                <button type="submit" class="w-full py-3 rounded-full text-sm font-bold transition"
                        style="background:{{ $brand['accent'] }};color:{{ $pal['on_accent'] }};">
                    Continue
                </button>
            </form>

            @if($brand['support_email'])
                <p class="text-[11px] text-slate-400">HR Helpdesk: {{ $brand['support_email'] }}</p>
            @endif
        </div>

        {{-- Right: Soft-Tinted Showcase Panel --}}
        <div class="hidden md:flex flex-col justify-between p-10" style="background:{{ $pal['primary_soft'] }};">
            <div class="text-right">
                <span class="inline-block px-3 py-1 rounded-full text-[10px] font-bold uppercase tracking-widest bg-white border border-slate-200" style="color:{{ $brand['primary'] }};">Soft Minimal</span>
            </div>
            <div class="space-y-4">
                <h2 class="text-3xl font-bold leading-tight" style="color:{{ $brand['primary'] }};">{{ $greeting }}</h2>
                <p class="text-sm text-slate-600 leading-relaxed">Clean, effortless payroll, payslips, leave requests, and tax summaries — all in one calm workspace.</p>
                <div class="grid grid-cols-2 gap-3 pt-2">
                    <div class="bg-white border border-slate-200 rounded-2xl p-3.5">
                        <div class="text-[10px] uppercase text-slate-400 font-bold">Payslips</div>
                        <div class="text-sm font-bold text-slate-900 mt-1">Instant PDF</div>
                    </div>
                    <div class="bg-white border border-slate-200 rounded-2xl p-3.5">
                        <div class="text-[10px] uppercase text-slate-400 font-bold">Leave</div>
                        <div class="text-sm font-bold text-slate-900 mt-1">Live Balances</div>
                    </div>
                </div>
            </div>
            <div class="text-[11px] text-slate-500">Powered by ZamSmart Payroll</div>
        </div>
    </div>
    @include('partials._password-toggle')
</body>
</html>
