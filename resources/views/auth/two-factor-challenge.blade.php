@extends('layouts.auth')

@section('title', 'Two-factor sign-in')
@section('panel-title', 'One more')
@section('panel-subtitle', 'step.')
@section('panel-body')
    <p>Your account is protected with two-factor sign-in, so payroll and personal data stay safe even if your password is stolen.</p>
@endsection

@section('content')
    <a href="{{ route('login') }}" class="inline-flex items-center gap-2 text-sm font-semibold text-slate-500 hover:text-accent transition">← Back to sign in</a>

    <p class="mt-8 flex items-center gap-3 text-sm font-semibold uppercase tracking-widest text-accent"><span class="h-3 w-3 bg-accent"></span> Two-factor sign-in</p>
    <h2 class="mt-3 text-4xl font-bold tracking-tight text-navy-900">Enter your <span class="font-light text-accent">code.</span></h2>

    <div x-data="{ recovery: false }">
        <p class="mt-4 text-slate-600" x-show="!recovery">Open your authenticator app and enter the 6-digit code for ZamSmart Payroll.</p>
        <p class="mt-4 text-slate-600" x-show="recovery" x-cloak>Enter one of the recovery codes you saved when you turned on two-factor sign-in. Each code works once.</p>

        @if($errors->any())
            <div class="mt-6 border-l-4 border-rose-500 bg-rose-50 px-4 py-3 text-sm text-rose-700" role="alert">{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ route('two-factor.verify') }}" class="mt-8 space-y-5">
            @csrf
            <div>
                <label for="code" class="block text-sm font-medium text-slate-700" x-text="recovery ? 'Recovery code' : 'Authentication code'">Authentication code</label>
                <input id="code" name="code" required autofocus autocomplete="one-time-code" :inputmode="recovery ? 'text' : 'numeric'" maxlength="20"
                       :placeholder="recovery ? 'xxxxx-xxxxx' : '123 456'"
                       class="mt-1 w-full border border-slate-300 px-4 py-3 text-lg tracking-widest focus:border-accent focus:outline-none">
            </div>
            <button type="submit" class="w-full bg-accent py-3.5 text-lg font-semibold text-white hover:bg-accent-light transition">Verify and sign in</button>
        </form>

        <button type="button" @click="recovery = !recovery" class="mt-5 text-sm font-semibold text-slate-500 hover:text-accent">
            <span x-show="!recovery">Lost your phone? Use a recovery code</span>
            <span x-show="recovery" x-cloak>Use the authenticator app instead</span>
        </button>
    </div>
@endsection
