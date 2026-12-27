@php
    $pal = $brand['palette'];
    $greeting = $brand['portal_greeting'] ?: ('Welcome back to '.$company->name);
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
<body class="min-h-screen flex flex-col" style="background:{{ $pal['primary_soft'] }};">
    <header class="bg-white border-b border-slate-200 px-6 py-4 flex items-center justify-between">
        <div class="flex items-center gap-2.5">
            <span class="h-7 w-7 rounded-lg inline-flex items-center justify-center font-bold text-xs" style="background:{{ $brand['primary'] }};color:{{ $pal['on_primary'] }};">{{ strtoupper(substr($company->name, 0, 1)) }}</span>
            <span class="font-bold text-slate-900">{{ $company->name }}</span>
        </div>
        @if($brand['support_email'])
            <span class="text-xs text-slate-500">Need help? {{ $brand['support_email'] }}</span>
        @endif
    </header>

    <main class="flex-1 flex items-center justify-center px-4 py-12">
        <div class="w-full max-w-md bg-white border border-slate-200 rounded-2xl overflow-hidden">
            <div class="px-8 py-5 border-b border-slate-100" style="background:{{ $pal['accent_soft'] }};">
                <span class="text-[10px] font-bold uppercase tracking-widest" style="color:{{ $brand['primary'] }};">HR &amp; Payroll Hub</span>
                <h1 class="mt-1 text-2xl font-bold text-slate-900">{{ $greeting }}</h1>
            </div>

            <div class="p-8 space-y-5">
                @if($errors->any())
                    <div class="border-l-4 border-rose-500 bg-rose-50 px-4 py-3 text-sm text-rose-700">{{ $errors->first() }}</div>
                @endif

                <form method="POST" action="{{ $isPreview ? '#' : route('login.post') }}" @if($isPreview) onsubmit="return false;" @endif class="space-y-4">
                    @csrf
                    <div>
                        <label for="email" class="block text-xs font-semibold text-slate-700 mb-1">Email Address</label>
                        <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email"
                               class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm focus:outline-none">
                    </div>
                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <label for="password" class="block text-xs font-semibold text-slate-700">Password</label>
                            <a href="{{ route('password.request') }}" class="text-xs font-semibold hover:underline" style="color:{{ $brand['primary'] }};">Forgot password?</a>
                        </div>
                        <input id="password" name="password" type="password" required autocomplete="current-password"
                               class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm focus:outline-none">
                    </div>
                    <label class="inline-flex items-center gap-2 text-xs text-slate-600">
                        <input type="checkbox" name="remember" value="1" class="rounded border-slate-300"> Keep me signed in
                    </label>
                    <button type="submit" class="w-full py-3 rounded-lg text-sm font-bold transition"
                            style="background:{{ $brand['primary'] }};color:{{ $pal['on_primary'] }};">
                        Sign in
                    </button>
                </form>
            </div>
        </div>
    </main>

    <footer class="py-4 text-center text-xs text-slate-500">
        {{ $brand['show_zamsmart_footer'] ? 'Powered by ZamSmart Payroll · '.$brand['slogan'] : ($brand['footer_text'] ?: $company->name) }}
    </footer>
    @include('partials._password-toggle')
</body>
</html>
