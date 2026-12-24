@extends('layouts.auth')

@section('title', 'Choose your password')
@section('panel-title', 'Welcome')
@section('panel-subtitle', 'aboard.')
@section('panel-body')
    <p>You signed in with a temporary password. Choose your own to keep your payslips and personal details private.</p>
@endsection

@section('content')
    <div class="flex items-center justify-between">
        <p class="flex items-center gap-3 text-sm font-semibold uppercase tracking-widest text-accent"><span class="h-3 w-3 bg-accent"></span> First sign-in</p>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button class="text-sm font-semibold text-slate-500 hover:text-accent">Sign out</button>
        </form>
    </div>
    <h2 class="mt-3 text-4xl font-bold tracking-tight text-navy-900">Choose your <span class="font-light text-accent">password.</span></h2>
    <p class="mt-4 text-slate-600">Signed in as <strong class="text-navy-900">{{ $user->email }}</strong>. Use at least 8 characters, with letters and numbers.</p>

    <form method="POST" action="{{ route('password.change.update') }}" class="mt-8 space-y-5">
        @csrf
        <div>
            <label for="password" class="block text-sm font-medium text-slate-700">New password</label>
            <input id="password" type="password" name="password" required autocomplete="new-password" autofocus
                   class="mt-1 w-full border border-slate-300 px-4 py-3 focus:border-accent focus:outline-none @error('password') border-rose-400 @enderror">
            @error('password')<p class="mt-1 text-sm text-rose-600">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="password_confirmation" class="block text-sm font-medium text-slate-700">Confirm new password</label>
            <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password"
                   class="mt-1 w-full border border-slate-300 px-4 py-3 focus:border-accent focus:outline-none">
        </div>
        <button type="submit" class="w-full bg-accent py-3.5 text-lg font-semibold text-white hover:bg-accent-light transition">Save password and continue</button>
    </form>
@endsection
