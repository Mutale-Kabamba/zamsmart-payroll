@extends('layouts.auth')

@section('title', 'Reset password')
@section('panel-title', 'Reset your')
@section('panel-subtitle', 'password.')
@section('panel-body')
    <p>Enter the email address linked to your ZamSmart Payroll account and we'll send you a secure link to choose a new password.</p>
@endsection

@section('content')
    <a href="{{ route('login') }}" class="inline-flex items-center gap-2 text-sm font-semibold text-slate-500 hover:text-accent transition">← Back to sign in</a>

    <p class="mt-8 flex items-center gap-3 text-sm font-semibold uppercase tracking-widest text-accent"><span class="h-3 w-3 bg-accent"></span> Account recovery</p>
    <h2 class="mt-3 text-4xl font-bold tracking-tight text-navy-900">Forgot your <span class="font-light text-accent">password?</span></h2>
    <p class="mt-2 text-slate-500">No problem. Enter your email below and we'll send you a reset link.</p>

    @if(session('status'))
        <div class="mt-6 border-l-4 border-emerald-500 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800" role="status">
            {{ session('status') }}
        </div>
    @endif

    @if($errors->any())
        <div class="mt-6 border-l-4 border-rose-500 bg-rose-50 px-4 py-3 text-sm text-rose-700" role="alert">
            {{ $errors->first() }}
        </div>
    @endif

    <form method="POST" action="{{ route('password.email') }}" class="mt-8 space-y-5">
        @csrf
        <div>
            <label for="email" class="block text-sm font-semibold text-navy-900 mb-1.5">Email address</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="email"
                class="w-full border border-slate-300 px-4 py-2.5 focus:border-accent focus:outline-none focus:ring-4 focus:ring-accent/15">
        </div>
        <button type="submit" class="w-full bg-accent py-3.5 text-lg font-semibold text-white hover:bg-accent-light transition">
            Send reset link
        </button>
    </form>
@endsection
