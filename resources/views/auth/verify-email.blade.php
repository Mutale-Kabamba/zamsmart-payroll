@extends('layouts.auth')

@section('title', 'Confirm your email')
@section('panel-title', 'One last')
@section('panel-subtitle', 'step.')
@section('panel-body')
    <p>Confirming your email address keeps your payroll account secure, and makes sure payslips and notices reach the right inbox.</p>
@endsection

@section('content')
    <div class="flex items-center justify-between">
        <p class="flex items-center gap-3 text-sm font-semibold uppercase tracking-widest text-accent"><span class="h-3 w-3 bg-accent"></span> Email verification</p>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button class="text-sm font-semibold text-slate-500 hover:text-accent">Sign out</button>
        </form>
    </div>
    <h2 class="mt-3 text-4xl font-bold tracking-tight text-navy-900">Check your <span class="font-light text-accent">inbox.</span></h2>
    <p class="mt-4 text-slate-600 leading-relaxed">
        We sent a confirmation link to <strong class="text-navy-900">{{ $user->email }}</strong>.
        Open it to confirm the address{{ $user->isAdmin() && $user->company?->isPending() ? ' — ZamSmart starts verifying your company once you do' : '' }}.
        The link expires in {{ \App\Mail\VerifyEmailMail::expiryLabel((int) config('auth.verification.expire', 60)) }}.
    </p>

    @if($errors->has('link'))
        <div class="mt-6 border-l-4 border-rose-500 bg-rose-50 px-4 py-3 text-sm text-rose-700" role="alert">{{ $errors->first('link') }}</div>
    @endif

    <form method="POST" action="{{ route('verification.send') }}" class="mt-8">
        @csrf
        <button type="submit" class="w-full bg-accent py-3.5 text-lg font-semibold text-white hover:bg-accent-light transition">Resend confirmation email</button>
    </form>
    <p class="mt-3 text-sm text-slate-500">Can't find it? Check your spam or promotions folder.</p>

    <details class="mt-10 border-t border-slate-200 pt-6" @if($errors->has('email')) open @endif>
        <summary class="cursor-pointer text-sm font-semibold text-navy-900 hover:text-accent">Wrong email address?</summary>
        <form method="POST" action="{{ route('verification.change-email') }}" class="mt-4 space-y-3">
            @csrf
            <label for="email" class="block text-sm font-medium text-slate-700">Correct email address</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="email"
                   class="w-full border border-slate-300 px-4 py-3 focus:border-accent focus:outline-none @error('email') border-rose-400 @enderror">
            @error('email')<p class="text-sm text-rose-600">{{ $message }}</p>@enderror
            <button type="submit" class="border border-navy-900 px-5 py-2.5 font-semibold text-navy-900 hover:bg-navy-900 hover:text-white transition">Update and resend</button>
        </form>
    </details>
@endsection
