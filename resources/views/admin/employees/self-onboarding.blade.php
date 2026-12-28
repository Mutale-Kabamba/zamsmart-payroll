@extends('layouts.app')
@section('title', 'Employee Self-Onboarding Links — ZamSmart Payroll')

@section('content')
<div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
    <div>
        <p class="text-[11px] font-bold uppercase tracking-widest text-accent">People</p>
        <h1 class="text-2xl font-bold text-slate-900">Employee Self-Onboarding Links</h1>
        <p class="text-sm text-slate-500">Send a private link so new hires enter their own NRC, TPIN, SSN, phone, and Bank/MoMo details — then click <strong>Verify &amp; Activate</strong>.</p>
    </div>
    <a href="{{ route('employees.index') }}" class="px-4 py-2 rounded-lg border border-slate-300 bg-white text-xs font-semibold text-navy-900 hover:bg-slate-50 text-center">← Back to Employees</a>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    {{-- Generate Link Form --}}
    <form method="POST" action="{{ route('employees.self-onboarding.store') }}" class="bg-white rounded-xl border border-slate-200 p-5 space-y-3 lg:sticky lg:top-6">
        @csrf
        <h2 class="text-base font-bold text-slate-900">Create Onboarding Link</h2>
        <p class="text-xs text-slate-500">All fields are optional — pre-fill anything you already know. Links stay valid for 14 days.</p>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
            <input name="first_name" placeholder="First name" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <input name="last_name" placeholder="Last name" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>
        <input name="email" type="email" placeholder="Email (optional)" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        <input name="job_title" placeholder="Job title (e.g. Sales Officer)" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
            <input name="department" placeholder="Department" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <input name="basic_salary" type="number" step="0.01" min="0" placeholder="Basic salary (ZMW)" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>

        <button type="submit" class="w-full px-4 py-2.5 rounded-lg bg-navy-900 hover:bg-navy-700 text-white text-sm font-semibold">
            Generate Invite Link
        </button>
    </form>

    {{-- Invites List --}}
    <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100">
            <h2 class="text-base font-bold text-slate-900">Active &amp; Submitted Invites</h2>
        </div>

        <div class="divide-y divide-slate-100">
            @forelse($invites as $invite)
                @php
                    $name = trim(($invite->first_name ?? '').' '.($invite->last_name ?? '')) ?: 'Unnamed New Hire';
                    $badge = match($invite->status) {
                        'submitted' => 'bg-amber-100 text-amber-800',
                        'activated' => 'bg-emerald-100 text-emerald-700',
                        default => $invite->isExpired() ? 'bg-rose-100 text-rose-700' : 'bg-slate-100 text-slate-700',
                    };
                    $statusLabel = $invite->isExpired() ? 'Expired' : ucfirst($invite->status);
                @endphp
                <div class="p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-bold text-slate-900 text-sm">{{ $name }}</span>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider {{ $badge }}">{{ $statusLabel }}</span>
                        </div>
                        <p class="text-xs text-slate-500 mt-0.5">
                            {{ $invite->job_title ?: 'No title set' }}
                            @if($invite->department) · {{ $invite->department }} @endif
                            @if($invite->basic_salary) · K{{ number_format($invite->basic_salary, 2) }} @endif
                            · Expires {{ $invite->expires_at->format('d M Y') }}
                        </p>
                        @if($invite->status === 'submitted' && is_array($invite->payload))
                            <p class="text-[11px] text-slate-600 mt-1">
                                NRC: <strong>{{ $invite->payload['nrc_number'] ?? '—' }}</strong>
                                · Phone: <strong>{{ $invite->payload['whatsapp_phone'] ?? '—' }}</strong>
                                · Paid via: <strong>{{ strtoupper(str_replace('_', ' ', $invite->payload['payment_method'] ?? 'cash')) }}</strong>
                            </p>
                        @endif
                    </div>

                    <div class="flex flex-wrap items-center gap-2 shrink-0">
                        @if($invite->status === 'pending' && ! $invite->isExpired())
                            <button type="button"
                                    @click="navigator.clipboard.writeText('{{ $invite->url() }}'); $el.textContent = 'Copied!'; setTimeout(() => $el.textContent = 'Copy Link', 1500)"
                                    class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white text-xs font-semibold text-navy-900 hover:bg-slate-50">
                                Copy Link
                            </button>
                            <a href="{{ $invite->url() }}" target="_blank" class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white text-xs font-semibold text-slate-700 hover:bg-slate-50">Open ↗</a>
                        @elseif($invite->status === 'submitted')
                            <form method="POST" action="{{ route('employees.self-onboarding.activate', $invite) }}">
                                @csrf
                                <button type="submit" class="px-3.5 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold">
                                    Verify &amp; Activate
                                </button>
                            </form>
                        @elseif($invite->status === 'activated' && $invite->employee)
                            <a href="{{ route('employees.edit', $invite->employee) }}" class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white text-xs font-semibold text-navy-900 hover:bg-slate-50">
                                View Employee →
                            </a>
                        @endif

                        @if($invite->status !== 'activated')
                            <form method="POST" action="{{ route('employees.self-onboarding.destroy', $invite) }}" onsubmit="return confirm('Remove this onboarding link?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="px-2.5 py-1.5 rounded-lg border border-rose-200 bg-rose-50 text-xs font-semibold text-rose-700 hover:bg-rose-100">Delete</button>
                            </form>
                        @endif
                    </div>
                </div>
            @empty
                <div class="p-8 text-center text-sm text-slate-500">
                    No onboarding links created yet. Use the form on the left to invite your first new hire.
                </div>
            @endforelse
        </div>
    </div>
</div>
@endsection
