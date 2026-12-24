@extends('layouts.auth')

@section('title', 'Sign in')
@section('panel-title', 'Welcome back')
@section('panel-subtitle', 'to ZamSmart Payroll.')
@section('panel-body')
    <p>Zambia-compliant payroll, statutory returns, payslips, and employee self-service — all in one secure workspace.</p>
    <ul class="mt-8 space-y-3 text-sm text-white/80">
        <li class="flex items-center gap-3"><span class="h-2.5 w-2.5 bg-accent shrink-0"></span> Progressive ZRA PAYE, NAPSA & NHIMA calculated automatically</li>
        <li class="flex items-center gap-3"><span class="h-2.5 w-2.5 bg-accent shrink-0"></span> Smart anomaly checks before every payroll approval</li>
        <li class="flex items-center gap-3"><span class="h-2.5 w-2.5 bg-accent shrink-0"></span> Instant PDF payslips, P9 tax summaries & employee document vault</li>
    </ul>
@endsection

@section('content')
    <a href="{{ route('home') }}" class="inline-flex items-center gap-2 text-sm font-semibold text-slate-500 hover:text-accent transition">← Back to home</a>

    <p class="mt-8 flex items-center gap-3 text-sm font-semibold uppercase tracking-widest text-accent"><span class="h-3 w-3 bg-accent"></span> Portal login</p>
    <h2 class="mt-3 text-4xl font-bold tracking-tight text-navy-900">Sign in to your <span class="font-light text-accent">account.</span></h2>
    @if(Route::has('register'))
        <p class="mt-2 text-slate-500">New employer? <a href="{{ route('register') }}" class="font-semibold text-accent hover:text-navy-900 transition">Register your company</a></p>
    @endif

    @if($errors->any())
        <div class="mt-6 border-l-4 border-rose-500 bg-rose-50 px-4 py-3 text-sm text-rose-700" role="alert">
            {{ $errors->first() }}
        </div>
    @endif

    <form method="POST" action="{{ route('login.post') }}" class="mt-8 space-y-5">
        @csrf
        <div>
            <label for="email" class="block text-sm font-semibold text-navy-900 mb-1.5">Email address</label>
            <input id="email" name="email" type="email" value="{{ old('email', 'admin@zamsmart.co.zm') }}" required autocomplete="email"
                class="w-full border border-slate-300 px-4 py-2.5 focus:border-accent focus:outline-none focus:ring-4 focus:ring-accent/15">
        </div>
        <div>
            <label for="password" class="block text-sm font-semibold text-navy-900 mb-1.5">Password</label>
            <input id="password" name="password" type="password" value="password" required autocomplete="current-password"
                class="w-full border border-slate-300 px-4 py-2.5 focus:border-accent focus:outline-none focus:ring-4 focus:ring-accent/15">
        </div>
        <label class="inline-flex items-center gap-2.5 text-sm text-slate-600 cursor-pointer">
            <input type="checkbox" name="remember" value="1" class="h-4 w-4 border-slate-300 text-accent focus:ring-accent">
            <span>Keep me signed in</span>
        </label>
        <button type="submit" class="w-full bg-accent py-3.5 text-lg font-semibold text-white hover:bg-accent-light transition">
            Sign in
        </button>
    </form>

    <div class="mt-10 pt-6 border-t border-slate-200">
        <p class="text-xs font-semibold uppercase tracking-widest text-slate-400 mb-3">Local Demo Accounts</p>
        <div class="grid sm:grid-cols-2 gap-3">
            <button type="button" onclick="document.getElementById('email').value='admin@zamsmart.co.zm';document.getElementById('password').value='password';"
                class="text-left p-3.5 border border-slate-200 hover:border-accent hover:bg-sky-50/60 transition">
                <div class="text-sm font-bold text-navy-900">HR / Admin</div>
                <div class="text-xs text-slate-500 truncate">admin@zamsmart.co.zm</div>
            </button>
            <button type="button" onclick="document.getElementById('email').value='mwansa@zamsmart.co.zm';document.getElementById('password').value='password';"
                class="text-left p-3.5 border border-slate-200 hover:border-accent hover:bg-sky-50/60 transition">
                <div class="text-sm font-bold text-navy-900">Employee ESS</div>
                <div class="text-xs text-slate-500 truncate">mwansa@zamsmart.co.zm</div>
            </button>
        </div>
    </div>
@endsection
