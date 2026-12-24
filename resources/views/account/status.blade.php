@extends('layouts.auth')

@php
    $state = $company?->status ?? 'missing';
    $copy = [
        'pending' => ['Thanks for', 'registering.', 'We\'re verifying your company', 'Verification in progress'],
        'rejected' => ['Almost', 'there.', 'Your application needs attention', 'Action needed'],
        'suspended' => ['Account', 'paused.', 'Your account is suspended', 'Suspended'],
        'missing' => ['Account', 'not linked.', 'Your login isn\'t linked to an employer', 'No employer'],
    ][$state] ?? ['Account', 'status.', 'Account status', ucfirst($state)];
@endphp

@section('title', 'Account status')
@section('panel-title', $copy[0])
@section('panel-subtitle', $copy[1])
@section('panel-body')
    <p>ZamSmart verifies every employer before payroll can be run, to keep employee and tax data safe.</p>
@endsection

@section('content')
    <div class="flex items-center justify-between">
        <p class="flex items-center gap-3 text-sm font-semibold uppercase tracking-widest text-accent"><span class="h-3 w-3 bg-accent"></span> {{ $copy[3] }}</p>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button class="text-sm font-semibold text-slate-500 hover:text-accent">Sign out</button>
        </form>
    </div>
    <h2 class="mt-3 text-4xl font-bold tracking-tight text-navy-900">{{ $copy[2] }}</h2>
    @if($company)<p class="mt-2 text-lg text-slate-500">{{ $company->name }}</p>@endif

    @if($errors->has('status'))
        <div class="mt-6 border-l-4 border-rose-500 bg-rose-50 px-4 py-3 text-sm text-rose-700">{{ $errors->first('status') }}</div>
    @endif

    @switch($state)
        @case('pending')
            <ol class="mt-10 space-y-0 border-l-2 border-slate-200">
                @foreach([
                    ['Application submitted', $company->submitted_at?->format('j F Y, H:i'), true],
                    ['ZamSmart verifies your details and documents', 'Usually within one to two working days', false],
                    ['Account approved — you\'ll get an email', 'Then add employees and run payroll', false],
                ] as [$title, $sub, $done])
                    <li class="relative pl-8 pb-8 last:pb-0">
                        <span class="absolute -left-[9px] top-1 h-4 w-4 {{ $done ? 'bg-accent' : 'border-2 border-slate-300 bg-white' }}"></span>
                        <p class="font-semibold {{ $done ? 'text-navy-900' : 'text-slate-600' }}">{{ $title }}</p>
                        <p class="text-sm text-slate-500">{{ $sub }}</p>
                    </li>
                @endforeach
            </ol>
            <p class="mt-10 text-sm text-slate-500">You can close this page. We'll email {{ auth()->user()->email }} as soon as your account is verified.</p>
            @break

        @case('rejected')
            <div class="mt-8 border-l-4 border-rose-500 bg-rose-50 px-5 py-4">
                <p class="text-xs font-semibold uppercase tracking-widest text-rose-600">Reason from ZamSmart</p>
                <p class="mt-1 text-rose-900">{{ $company->rejection_reason }}</p>
            </div>

            @if($canResubmit)
                <form method="POST" action="{{ route('account.resubmit') }}" enctype="multipart/form-data" class="mt-10 space-y-8">
                    @csrf
                    <section>
                        <h3 class="text-lg font-semibold text-navy-900 mb-5">Correct your company details</h3>
                        @include('partials.employer.company-fields', ['values' => $company])
                    </section>
                    <section>
                        <h3 class="text-lg font-semibold text-navy-900 mb-1">Upload new documents <span class="text-sm font-normal text-slate-500">(if needed)</span></h3>
                        @if($documents->isNotEmpty())
                            <p class="mb-4 text-sm text-slate-500">Already uploaded: {{ $documents->map(fn ($d) => $d->label())->unique()->join(', ') }}.</p>
                        @endif
                        @include('partials.employer.document-fields', ['required' => false])
                    </section>
                    <button type="submit" class="w-full bg-accent py-3.5 text-lg font-semibold text-white hover:bg-accent-light transition">Re-submit for verification</button>
                </form>
            @else
                <p class="mt-6 text-slate-600">Your company administrator can correct the details and re-apply.</p>
            @endif
            @break

        @case('suspended')
            <div class="mt-8 border-l-4 border-amber-500 bg-amber-50 px-5 py-4">
                <p class="text-xs font-semibold uppercase tracking-widest text-amber-700">Reason</p>
                <p class="mt-1 text-amber-900">{{ $company->suspended_reason ?: 'No reason given.' }}</p>
            </div>
            <p class="mt-6 text-slate-600">
                @if(auth()->user()->isAdmin())
                    Your data is kept safe and nothing has been deleted. To resolve this, reply to the suspension email from ZamSmart.
                @else
                    Payroll access for your employer is paused. Please contact your HR department.
                @endif
            </p>
            @break

        @default
            <p class="mt-6 text-slate-600">Please contact your HR administrator, or <a href="{{ route('register') }}" class="font-semibold text-accent">register your company</a>.</p>
    @endswitch
@endsection
