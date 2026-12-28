@extends('layouts.auth')

@section('title', 'Register your company')
@section('panel-title', 'Get started')
@section('panel-subtitle', 'in three steps.')
@section('panel-body')
    <ol class="space-y-6">
        @foreach([
            ['Register', 'Tell us about your company and upload your PACRA and ZRA TPIN certificates.'],
            ['We verify', 'ZamSmart checks your details, usually within one to two working days.'],
            ['Run payroll', 'Once approved, add your employees and run your first Zambia-compliant payroll.'],
        ] as $i => [$t, $b])
            <li class="flex gap-4">
                <span class="text-3xl font-light text-accent tabular-nums leading-none">0{{ $i + 1 }}</span>
                <div><p class="font-semibold text-white">{{ $t }}</p><p class="text-white/70">{{ $b }}</p></div>
            </li>
        @endforeach
    </ol>
@endsection

@section('content')
    <a href="{{ route('home') }}" class="inline-flex items-center gap-2 text-sm font-semibold text-slate-500 hover:text-accent transition">← Back to home</a>

    <p class="mt-8 flex items-center gap-3 text-sm font-semibold uppercase tracking-widest text-accent"><span class="h-3 w-3 bg-accent"></span> Employer sign-up</p>
    <h2 class="mt-3 text-4xl font-bold tracking-tight text-navy-900">Register your <span class="font-light text-accent">company.</span></h2>
    <p class="mt-2 text-slate-500">Already registered? <a href="{{ route('login') }}" class="font-semibold text-accent hover:text-navy-900">Sign in</a></p>

    @if($errors->any())
        <div class="mt-6 border-l-4 border-rose-500 bg-rose-50 px-4 py-3 text-sm text-rose-700" role="alert">Please correct the highlighted fields below.</div>
    @endif

    <form method="POST" action="{{ route('register.store') }}" enctype="multipart/form-data" class="mt-8 space-y-10">
        @csrf

        <section>
            <h3 class="flex items-center gap-3 text-lg font-semibold text-navy-900"><span class="text-accent tabular-nums">01</span> Company details</h3>
            <div class="mt-5">@include('partials.employer.company-fields')</div>
        </section>

        <section>
            <h3 class="flex items-center gap-3 text-lg font-semibold text-navy-900"><span class="text-accent tabular-nums">02</span> Your administrator account</h3>
            <div class="mt-5 grid sm:grid-cols-2 gap-5">
                <div class="sm:col-span-2">
                    <label for="admin_name" class="block text-sm font-semibold text-navy-900 mb-1.5">Your full name *</label>
                    <input id="admin_name" name="admin[name]" value="{{ old('admin.name') }}" required autocomplete="name"
                        class="w-full border border-slate-300 px-4 py-2.5 focus:border-accent focus:outline-none focus:ring-4 focus:ring-accent/15">
                    @error('admin.name')<p class="mt-1 text-sm text-rose-600">{{ $message }}</p>@enderror
                </div>
                <div class="sm:col-span-2">
                    <label for="admin_email" class="block text-sm font-semibold text-navy-900 mb-1.5">Your email (used to sign in) *</label>
                    <input id="admin_email" type="email" name="admin[email]" value="{{ old('admin.email') }}" required autocomplete="email"
                        class="w-full border border-slate-300 px-4 py-2.5 focus:border-accent focus:outline-none focus:ring-4 focus:ring-accent/15">
                    @error('admin.email')<p class="mt-1 text-sm text-rose-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="admin_password" class="block text-sm font-semibold text-navy-900 mb-1.5">Password *</label>
                    <input id="admin_password" type="password" name="admin[password]" required autocomplete="new-password"
                        class="w-full border border-slate-300 px-4 py-2.5 focus:border-accent focus:outline-none focus:ring-4 focus:ring-accent/15">
                    @error('admin.password')<p class="mt-1 text-sm text-rose-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="admin_password_confirmation" class="block text-sm font-semibold text-navy-900 mb-1.5">Confirm password *</label>
                    <input id="admin_password_confirmation" type="password" name="admin[password_confirmation]" required autocomplete="new-password"
                        class="w-full border border-slate-300 px-4 py-2.5 focus:border-accent focus:outline-none focus:ring-4 focus:ring-accent/15">
                </div>
            </div>
            <p class="mt-2 text-xs text-slate-500">At least 8 characters, with letters and numbers.</p>
        </section>

        <section>
            <h3 class="flex items-center gap-3 text-lg font-semibold text-navy-900"><span class="text-accent tabular-nums">03</span> Verification documents</h3>
            <div class="mt-5">@include('partials.employer.document-fields')</div>
        </section>

        <div>
            <div class="mb-4">
                <label class="block text-xs font-semibold text-slate-700 mb-1">Promo / Referral Code <span class="font-normal text-slate-400">(optional)</span></label>
                <input type="text" name="referral_code" value="{{ old('referral_code', $refCode ?? '') }}" maxlength="40" placeholder="e.g. PARTNER20"
                       class="w-full sm:w-64 border border-slate-300 px-3 py-2 text-sm uppercase">
            </div>
            <label class="flex items-start gap-3 text-sm text-slate-600">
                <input type="checkbox" name="accept_terms" value="1" @checked(old('accept_terms')) required class="mt-0.5 h-4 w-4 border-slate-300 text-accent focus:ring-accent">
                <span>I confirm I am authorised to register this company, and I accept the
                    @if(Route::has('legal.terms'))<a href="{{ route('legal.terms') }}" target="_blank" class="font-semibold text-accent">Terms of Service</a>@else Terms of Service @endif
                    and
                    @if(Route::has('legal.privacy'))<a href="{{ route('legal.privacy') }}" target="_blank" class="font-semibold text-accent">Privacy Policy</a>@else Privacy Policy @endif.
                </span>
            </label>
            @error('accept_terms')<p class="mt-1 text-sm text-rose-600">{{ $message }}</p>@enderror
        </div>

        <button type="submit" class="w-full bg-accent py-3.5 text-lg font-semibold text-white hover:bg-accent-light transition">Submit for verification</button>
    </form>
@endsection
