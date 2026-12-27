@extends($layout)
@section('title', 'Two-factor sign-in — ZamSmart Payroll')

@section('content')
<div class="max-w-3xl">
    <p class="text-[11px] font-bold uppercase tracking-widest text-accent">Account security</p>
    <h1 class="text-2xl font-bold text-slate-900">Two-factor sign-in</h1>
    <p class="text-sm text-slate-500">After your password, you'll also enter a 6-digit code from an authenticator app on your phone (Google Authenticator, Microsoft Authenticator or Authy).</p>

    @if (session('success'))
        <div class="mt-5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 text-sm">{{ session('success') }}</div>
    @endif
    @if ($required && ! $user->hasTwoFactor())
        <div class="mt-5 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 px-4 py-3 text-sm">
            <strong>Required for your role.</strong> Because you can see and change payroll data, turn on two-factor sign-in to continue.
        </div>
    @endif
    @if ($errors->any())
        <div class="mt-5 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 text-sm">{{ $errors->first() }}</div>
    @endif

    @if ($recoveryCodes)
        <div class="mt-6 rounded-xl border-2 border-[#4aa8ff] bg-white p-6">
            <h2 class="text-base font-bold text-navy-900">Your recovery codes</h2>
            <p class="text-sm text-slate-600 mt-1">If you lose your phone, each of these codes lets you sign in once. Print them or keep them in a password manager. <strong>They won't be shown again.</strong></p>
            <div class="mt-4 grid grid-cols-2 gap-2 font-mono text-sm">
                @foreach ($recoveryCodes as $code)
                    <div class="rounded-lg bg-slate-50 border border-slate-200 px-3 py-2 text-center tracking-wider">{{ $code }}</div>
                @endforeach
            </div>
            <a href="{{ $user->homeRoute() }}" class="mt-5 inline-block rounded-lg bg-[#05214f] px-4 py-2 text-sm font-semibold text-white">I've saved them, continue</a>
        </div>
    @endif

    @if ($user->hasTwoFactor())
        <div class="mt-6 rounded-xl border border-slate-200 bg-white p-6">
            <div class="flex items-center gap-2">
                <span class="rounded-full bg-emerald-50 px-2.5 py-0.5 text-[11px] font-bold text-emerald-700 ring-1 ring-emerald-200">On</span>
                <p class="text-sm text-slate-700">Turned on {{ $user->two_factor_confirmed_at->format('j M Y') }} · {{ count((array) $user->two_factor_recovery_codes) }} recovery codes left</p>
            </div>

            <div class="mt-6 grid grid-cols-1 sm:grid-cols-2 gap-4">
                <form method="POST" action="{{ route('two-factor.recovery-codes') }}" class="space-y-2">
                    @csrf
                    <label class="block text-xs font-semibold text-slate-700">Make new recovery codes</label>
                    <input type="password" name="current_password" required placeholder="Your password" autocomplete="current-password" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <button class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">New recovery codes</button>
                </form>
                @unless ($required)
                    <form method="POST" action="{{ route('two-factor.disable') }}" class="space-y-2">
                        @csrf
                        @method('DELETE')
                        <label class="block text-xs font-semibold text-slate-700">Turn off two-factor sign-in</label>
                        <input type="password" name="current_password" required placeholder="Your password" autocomplete="current-password" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <button class="rounded-lg border border-rose-300 px-4 py-2 text-sm font-semibold text-rose-700 hover:bg-rose-50">Turn off</button>
                    </form>
                @endunless
            </div>
        </div>
    @else
        <div class="mt-6 rounded-xl border border-slate-200 bg-white p-6">
            <ol class="space-y-5 text-sm text-slate-700">
                <li>
                    <p class="font-semibold text-navy-900">1. Scan this QR code with your authenticator app</p>
                    <img src="{{ $qr }}" alt="QR code for your authenticator app" class="mt-3 h-48 w-48 rounded-lg border border-slate-200 bg-white p-2">
                    <p class="mt-2 text-xs text-slate-500">Can't scan? Enter this key in the app instead: <span class="font-mono font-semibold tracking-wider text-navy-900">{{ $secret }}</span></p>
                </li>
                <li>
                    <p class="font-semibold text-navy-900">2. Enter the 6-digit code the app shows</p>
                    <form method="POST" action="{{ route('two-factor.confirm') }}" class="mt-3 flex flex-wrap gap-2">
                        @csrf
                        <input name="code" required inputmode="numeric" autocomplete="one-time-code" maxlength="10" placeholder="123 456" class="w-40 rounded-lg border border-slate-300 px-3 py-2 text-lg tracking-widest">
                        <button class="rounded-lg bg-[#05214f] px-4 py-2 text-sm font-semibold text-white hover:bg-navy-700">Turn on</button>
                    </form>
                </li>
            </ol>
        </div>
        <form method="POST" action="{{ route('logout') }}" class="mt-4">
            @csrf
            <button class="text-sm font-semibold text-slate-500 hover:text-accent">Sign out</button>
        </form>
    @endif
</div>
@endsection
