@extends('layouts.auth')

@section('title', 'Choose a new password')
@section('panel-title', 'Choose a new')
@section('panel-subtitle', 'password.')
@section('panel-body')
    <p>Pick a strong password with at least 8 characters to keep your ZamSmart Payroll account secure.</p>
@endsection

@section('content')
    <a href="{{ route('login') }}" class="inline-flex items-center gap-2 text-sm font-semibold text-slate-500 hover:text-accent transition">← Back to sign in</a>

    <p class="mt-8 flex items-center gap-3 text-sm font-semibold uppercase tracking-widest text-accent"><span class="h-3 w-3 bg-accent"></span> Password reset</p>
    <h2 class="mt-3 text-4xl font-bold tracking-tight text-navy-900">Set your new <span class="font-light text-accent">password.</span></h2>

    @if($errors->any())
        <div class="mt-6 border-l-4 border-rose-500 bg-rose-50 px-4 py-3 text-sm text-rose-700" role="alert">
            {{ $errors->first() }}
        </div>
    @endif

    <form method="POST" action="{{ route('password.update') }}" class="mt-8 space-y-5">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <div>
            <label for="email" class="block text-sm font-semibold text-navy-900 mb-1.5">Email address</label>
            <input id="email" name="email" type="email" value="{{ old('email', $email) }}" required autocomplete="email"
                class="w-full border border-slate-300 px-4 py-2.5 focus:border-accent focus:outline-none focus:ring-4 focus:ring-accent/15">
        </div>
        <div>
            <label for="password" class="block text-sm font-semibold text-navy-900 mb-1.5">New password</label>
            <input id="password" name="password" type="password" required autofocus autocomplete="new-password"
                class="w-full border border-slate-300 px-4 py-2.5 focus:border-accent focus:outline-none focus:ring-4 focus:ring-accent/15">
        </div>
        <div>
            <label for="password_confirmation" class="block text-sm font-semibold text-navy-900 mb-1.5">Confirm new password</label>
            <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password"
                class="w-full border border-slate-300 px-4 py-2.5 focus:border-accent focus:outline-none focus:ring-4 focus:ring-accent/15">
        </div>
        <button type="submit" class="w-full bg-accent py-3.5 text-lg font-semibold text-white hover:bg-accent-light transition">
            Reset password
        </button>
    </form>
@endsection
