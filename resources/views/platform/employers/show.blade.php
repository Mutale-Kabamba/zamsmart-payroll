@extends('layouts.platform')
@section('title', $employer->name)

@section('content')
    <a href="{{ route('platform.employers.index', ['status' => $employer->status]) }}" class="text-sm font-semibold text-slate-500 hover:text-accent">← Back to employers</a>

    <div class="mt-4 flex flex-col lg:flex-row lg:items-start lg:justify-between gap-4">
        <div>
            <div class="flex items-center gap-3">
                <h1 class="text-3xl font-bold text-navy-900">{{ $employer->name }}</h1>
                @include('platform.partials.status-badge', ['status' => $employer->status])
            </div>
            <p class="mt-1 text-slate-500">Submitted {{ $employer->submitted_at?->format('j M Y, H:i') ?? '—' }}
                @if($employer->verified_at) · {{ $employer->isRejected() ? 'Rejected' : 'Verified' }} {{ $employer->verified_at->format('j M Y') }}{{ $employer->verifier ? ' by '.$employer->verifier->name : '' }} @endif
            </p>
        </div>
    </div>

    @if($employer->isRejected() && $employer->rejection_reason)
        <div class="mt-6 border-l-4 border-rose-500 bg-rose-50 px-4 py-3 text-sm text-rose-800"><span class="font-semibold">Rejection reason:</span> {{ $employer->rejection_reason }}</div>
    @endif
    @if($employer->isSuspended() && $employer->suspended_reason)
        <div class="mt-6 border-l-4 border-amber-500 bg-amber-50 px-4 py-3 text-sm text-amber-800"><span class="font-semibold">Suspension reason:</span> {{ $employer->suspended_reason }}</div>
    @endif

    <div class="mt-8 grid lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 space-y-6">
            <section class="bg-white border border-slate-200 p-6">
                <h2 class="text-lg font-semibold text-navy-900">Registration details</h2>
                <dl class="mt-4 grid sm:grid-cols-2 gap-x-8 gap-y-4 text-sm">
                    @foreach([
                        'Company name' => $employer->name,
                        'ZRA TPIN' => $employer->tpin,
                        'PACRA registration no.' => $employer->pacra_number,
                        'NAPSA employer no.' => $employer->napsa_employer_no,
                        'NHIMA employer no.' => $employer->nhima_employer_no,
                        'Company email' => $employer->email,
                        'Phone' => $employer->phone,
                        'Physical address' => $employer->address,
                    ] as $label => $value)
                        <div class="border-b border-slate-100 pb-2">
                            <dt class="text-xs uppercase tracking-wider text-slate-400">{{ $label }}</dt>
                            <dd class="mt-0.5 font-semibold text-navy-900">{{ $value ?: '—' }}</dd>
                        </div>
                    @endforeach
                </dl>
            </section>

            <section class="bg-white border border-slate-200 p-6">
                <h2 class="text-lg font-semibold text-navy-900">Verification documents</h2>
                <ul class="mt-4 divide-y divide-slate-100">
                    @forelse($employer->verificationDocuments as $doc)
                        <li class="flex items-center justify-between gap-4 py-3 text-sm">
                            <div>
                                <p class="font-semibold text-navy-900">{{ $doc->label() }}</p>
                                <p class="text-xs text-slate-500">{{ $doc->original_filename }} · {{ number_format(($doc->file_size ?? 0) / 1024) }} KB · uploaded {{ $doc->created_at->format('j M Y') }}</p>
                            </div>
                            <a href="{{ route('platform.employers.document', [$employer, $doc]) }}" class="shrink-0 border border-accent px-3 py-1.5 font-semibold text-accent hover:bg-accent hover:text-white transition">Download</a>
                        </li>
                    @empty
                        <li class="py-3 text-sm text-slate-500">No documents uploaded.</li>
                    @endforelse
                </ul>
                <p class="mt-4 text-xs text-slate-500">Check the certificate details against PACRA and ZRA records before approving.</p>
            </section>
        </div>

        <aside class="space-y-6">
            <section class="bg-white border border-slate-200 p-6" x-data="{ mode: null }">
                <h2 class="text-lg font-semibold text-navy-900">Decision</h2>

                @php($awaitingEmail = config('auth.verification.required') && $employer->admins->isNotEmpty() && $employer->admins->every(fn ($a) => ! $a->hasVerifiedEmail()))
                @if(($employer->isPending() || $employer->isRejected()) && $awaitingEmail)
                    <p class="mt-4 border-l-4 border-amber-500 bg-amber-50 px-4 py-3 text-sm text-amber-800">The applicant hasn't confirmed their email address yet. You can approve once they do, or reject the application.</p>
                @elseif($employer->isPending() || $employer->isRejected())
                    <form method="POST" action="{{ route('platform.employers.approve', $employer) }}" class="mt-4">
                        @csrf
                        <button class="w-full bg-emerald-600 py-2.5 font-semibold text-white hover:bg-emerald-700">Approve employer</button>
                    </form>
                @endif

                @if($employer->isPending())
                    <button type="button" @click="mode = mode === 'reject' ? null : 'reject'" class="mt-3 w-full border border-rose-300 py-2.5 font-semibold text-rose-700 hover:bg-rose-50">Reject…</button>
                    <form x-show="mode === 'reject'" x-cloak method="POST" action="{{ route('platform.employers.reject', $employer) }}" class="mt-3 space-y-2">
                        @csrf
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500">Reason (sent to the employer)</label>
                        <textarea name="reason" rows="4" required class="w-full border border-slate-300 px-3 py-2 text-sm focus:border-accent focus:outline-none" placeholder="e.g. The TPIN on the certificate does not match the TPIN entered.">{{ old('reason') }}</textarea>
                        <button class="w-full bg-rose-600 py-2 font-semibold text-white hover:bg-rose-700">Confirm rejection</button>
                    </form>
                @endif

                @if($employer->isApproved())
                    <p class="mt-3 text-sm text-slate-600">This employer is active and using ZamSmart Payroll.</p>
                    <button type="button" @click="mode = mode === 'suspend' ? null : 'suspend'" class="mt-4 w-full border border-amber-300 py-2.5 font-semibold text-amber-700 hover:bg-amber-50">Suspend…</button>
                    <form x-show="mode === 'suspend'" x-cloak method="POST" action="{{ route('platform.employers.suspend', $employer) }}" class="mt-3 space-y-2">
                        @csrf
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500">Reason (sent to the employer)</label>
                        <textarea name="reason" rows="4" required class="w-full border border-slate-300 px-3 py-2 text-sm focus:border-accent focus:outline-none"></textarea>
                        <button class="w-full bg-amber-600 py-2 font-semibold text-white hover:bg-amber-700">Confirm suspension</button>
                    </form>
                @endif

                @if($employer->isSuspended())
                    <form method="POST" action="{{ route('platform.employers.reactivate', $employer) }}" class="mt-4">
                        @csrf
                        <button class="w-full bg-accent py-2.5 font-semibold text-white hover:bg-accent-light">Reactivate employer</button>
                    </form>
                @endif

                @if($employer->isRejected())
                    <p class="mt-3 text-xs text-slate-500">The employer can correct their details and re-apply; it will then return to Pending.</p>
                @endif
            </section>

            <section class="bg-white border border-slate-200 p-6">
                <h2 class="text-lg font-semibold text-navy-900">Account administrator</h2>
                @foreach($employer->admins as $admin)
                    <div class="mt-3 text-sm">
                        <p class="font-semibold text-navy-900">{{ $admin->name }}</p>
                        <p class="text-slate-500">{{ $admin->email }}</p>
                        @if($admin->hasVerifiedEmail())
                            <p class="mt-1 text-xs font-semibold text-emerald-700">Email confirmed {{ $admin->email_verified_at->format('j M Y') }}</p>
                        @else
                            <p class="mt-1 text-xs font-semibold text-amber-700">Email not confirmed yet</p>
                        @endif
                    </div>
                @endforeach
                @if($employer->isApproved() && $employer->admins->isNotEmpty())
                    <form method="POST" action="{{ route('platform.employers.resend-invite', $employer) }}" class="mt-4">
                        @csrf
                        <button class="text-sm font-semibold text-accent hover:text-navy-900">Send set-password link</button>
                    </form>
                @endif
            </section>

            <p class="text-xs text-slate-500 leading-relaxed">For privacy, employee, payroll and payslip data of employers is never shown in the Super Admin console.</p>
        </aside>
    </div>
@endsection
