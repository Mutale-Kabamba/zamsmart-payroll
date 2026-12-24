@extends('layouts.auth')

@section('title', 'Create your password')
@section('panel-title', 'Welcome')
@section('panel-subtitle', 'aboard.')
@section('panel-body')
    <p>Your company is set up on ZamSmart Payroll. Create a password to sign in as its administrator.</p>
@endsection

@section('content')
    <p class="mt-8 flex items-center gap-3 text-sm font-semibold uppercase tracking-widest text-accent"><span class="h-3 w-3 bg-accent"></span> Account setup</p>
    <h2 class="mt-3 text-4xl font-bold tracking-tight text-navy-900">Create your <span class="font-light text-accent">password.</span></h2>

    @if($errors->any())
        <div class="mt-6 border-l-4 border-rose-500 bg-rose-50 px-4 py-3 text-sm text-rose-700" role="alert">{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ route('password.set.store') }}" class="mt-8 space-y-5">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <div>
            <label for="email" class="block text-sm font-semibold text-navy-900 mb-1.5">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email', $email) }}" required readonly
                class="w-full border border-slate-200 bg-slate-50 px-4 py-3 text-navy-900">
        </div>
        <div>
            <label for="password" class="block text-sm font-semibold text-navy-900 mb-1.5">New password</label>
            <input id="password" type="password" name="password" required autocomplete="new-password" autofocus
                class="w-full border border-slate-300 px-4 py-3 focus:border-accent focus:outline-none focus:ring-4 focus:ring-accent/15">
            <p class="mt-1 text-xs text-slate-500">At least 8 characters, with letters and numbers.</p>
        </div>
        <div>
            <label for="password_confirmation" class="block text-sm font-semibold text-navy-900 mb-1.5">Confirm password</label>
            <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password"
                class="w-full border border-slate-300 px-4 py-3 focus:border-accent focus:outline-none focus:ring-4 focus:ring-accent/15">
        </div>
        <button type="submit" class="w-full bg-accent py-3.5 text-lg font-semibold text-white hover:bg-accent-light transition">Set password &amp; sign in</button>
    </form>
@endsection
