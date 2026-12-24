@extends('layouts.platform')
@section('title', 'Register employer')

@section('content')
    <a href="{{ route('platform.employers.index') }}" class="text-sm font-semibold text-slate-500 hover:text-accent">← Back to employers</a>
    <h1 class="mt-4 text-3xl font-bold text-navy-900">Register an <span class="font-light text-accent">employer.</span></h1>
    <p class="mt-2 max-w-2xl text-slate-600">The employer is approved straight away. Their administrator gets an email to set a password and then runs payroll themselves — you won't see their payroll data.</p>

    <form method="POST" action="{{ route('platform.employers.store') }}" enctype="multipart/form-data" class="mt-8 max-w-3xl space-y-8">
        @csrf
        <section class="bg-white border border-slate-200 p-6">
            <h2 class="text-lg font-semibold text-navy-900 mb-5">Company details</h2>
            @include('partials.employer.company-fields')
        </section>

        <section class="bg-white border border-slate-200 p-6">
            <h2 class="text-lg font-semibold text-navy-900 mb-5">Employer administrator</h2>
            <div class="grid sm:grid-cols-2 gap-5">
                <div>
                    <label for="admin_name" class="block text-sm font-semibold text-navy-900 mb-1.5">Full name *</label>
                    <input id="admin_name" name="admin[name]" value="{{ old('admin.name') }}" required class="w-full border border-slate-300 px-4 py-2.5 focus:border-accent focus:outline-none">
                    @error('admin.name')<p class="mt-1 text-sm text-rose-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="admin_email" class="block text-sm font-semibold text-navy-900 mb-1.5">Email *</label>
                    <input id="admin_email" type="email" name="admin[email]" value="{{ old('admin.email') }}" required class="w-full border border-slate-300 px-4 py-2.5 focus:border-accent focus:outline-none">
                    @error('admin.email')<p class="mt-1 text-sm text-rose-600">{{ $message }}</p>@enderror
                </div>
            </div>
            <p class="mt-3 text-xs text-slate-500">They'll receive a link (valid for 3 days) to create their own password.</p>
        </section>

        <section class="bg-white border border-slate-200 p-6">
            <h2 class="text-lg font-semibold text-navy-900 mb-5">Verification documents <span class="text-sm font-normal text-slate-500">(optional)</span></h2>
            @include('partials.employer.document-fields', ['required' => false])
        </section>

        <button type="submit" class="bg-accent px-8 py-3 text-lg font-semibold text-white hover:bg-accent-light transition">Register &amp; send invitation</button>
    </form>
@endsection
