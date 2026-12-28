@extends('layouts.app')
@section('title', 'My Self-Service Portal — ZamSmart Payroll')

@section('content')
@php
    $latest = $payslips->first();
    $hour = (int) now()->format('G');
    $greeting = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');
    $monthName = fn ($period) => rescue(fn () => \Carbon\Carbon::createFromFormat('Y-m', $period)->format('F Y'), $period, false);
@endphp

<div class="mb-5">
    <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ $greeting }}, {{ $employee->first_name }}</h1>
    <p class="text-sm text-slate-500">{{ $employee->job_title }} · {{ $employee->staff_no }}</p>
</div>

{{-- In-App Document Prompt Notification (shown immediately upon login) --}}
@if($pendingDocsCount > 0)
    <div role="alert" class="mb-4 flex flex-col gap-3 rounded-xl border-2 border-amber-300 bg-amber-50 p-4 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex items-start gap-3">
            <span class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-amber-500 text-sm font-bold text-white">{{ $pendingDocsCount }}</span>
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-amber-800">Action Required · Document Upload</p>
                <p class="mt-0.5 text-sm font-semibold text-amber-950">
                    You have {{ $pendingDocsCount }} required {{ Str::plural('document', $pendingDocsCount) }} waiting to be uploaded for HR.
                </p>
            </div>
        </div>
        <x-ui.button :href="route('portal.documents')" class="!bg-amber-600 hover:!bg-amber-700 sm:shrink-0">Upload Documents →</x-ui.button>
    </div>
@endif

{{-- Pending Contract Alert --}}
@if($contracts->where('status', 'sent')->isNotEmpty())
    <div class="mb-4 rounded-xl border-2 border-accent bg-sky-50/70 p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h2 class="text-base font-bold text-navy-900">Your employment contract is ready to sign</h2>
            <p class="text-sm text-slate-600 mt-0.5">Review and sign it online from your Documents page.</p>
        </div>
        <a href="{{ route('portal.documents') }}" class="px-4 py-2 rounded-lg bg-navy-900 hover:bg-navy-700 text-white text-sm font-semibold text-center shrink-0">
            Open Documents →
        </a>
    </div>
@endif

{{-- The two things staff open the portal for: their latest payslip and their leave --}}
<div class="mb-6 grid grid-cols-1 gap-4 md:grid-cols-2">
    <section class="rounded-2xl bg-gradient-to-br from-navy-900 to-navy-700 p-5 text-white shadow-sm sm:p-6" aria-labelledby="latest-payslip">
        @if($latest)
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p id="latest-payslip" class="text-xs font-semibold uppercase tracking-wider text-white/70">Latest payslip</p>
                    <p class="mt-0.5 text-sm font-semibold">{{ $monthName($latest->payrollRun->period) }} <span class="font-normal text-white/60">· {{ $latest->payrollRun->period }}</span></p>
                </div>
                @if($latest->payrollRun->pay_date)
                    <span class="rounded-full bg-white/10 px-2.5 py-1 text-[11px] font-semibold text-white/80">Paid {{ $latest->payrollRun->pay_date->format('d M') }}</span>
                @endif
            </div>
            <div class="mt-4 text-xs text-white/70">Net pay</div>
            <div class="text-3xl font-bold tabular-nums">K {{ number_format($latest->net_pay, 2) }}</div>
            <p class="mt-1 text-xs text-white/70 tabular-nums">Gross K {{ number_format($latest->gross_pay, 2) }} · Deductions K {{ number_format($latest->total_deductions, 2) }}</p>
            <div class="mt-5 grid grid-cols-2 gap-2">
                <a href="{{ route('payslips.download', $latest) }}" class="inline-flex items-center justify-center gap-1.5 rounded-lg bg-white px-3 py-2.5 text-sm font-semibold text-navy-900 hover:bg-sky-50">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3"/></svg>
                    Download PDF
                </a>
                <a href="{{ route('portal.payslips') }}" class="inline-flex items-center justify-center rounded-lg border border-white/25 px-3 py-2.5 text-sm font-semibold text-white hover:bg-white/10">All payslips</a>
            </div>
        @else
            <p id="latest-payslip" class="text-xs font-semibold uppercase tracking-wider text-white/70">Payslips</p>
            <p class="mt-3 text-lg font-semibold">Your first payslip will appear here</p>
            <p class="mt-1 text-sm text-white/70">As soon as your employer approves a payroll that includes you, you can open and download it here, even offline.</p>
        @endif
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6" aria-labelledby="leave-card">
        <p id="leave-card" class="text-xs font-semibold uppercase tracking-wider text-slate-500">Annual leave</p>
        <div class="mt-3 flex items-baseline gap-2">
            <span class="text-3xl font-bold tabular-nums text-slate-900">{{ number_format($employee->annual_leave_balance, 1) }}</span>
            <span class="text-sm text-slate-500">days available</span>
        </div>
        <p class="mt-1 text-xs text-slate-500">
            @if($leavePendingCount > 0)
                {{ $leavePendingCount }} {{ Str::plural('request', $leavePendingCount) }} waiting for approval.
            @else
                No requests waiting for approval.
            @endif
        </p>
        <div class="mt-5 grid grid-cols-2 gap-2">
            <x-ui.button :href="route('portal.leave')" size="lg">Request leave</x-ui.button>
            <x-ui.button :href="route('portal.leave')" variant="secondary" size="lg">My requests</x-ui.button>
        </div>
    </section>
</div>

@if($attendance)
    @include('portal._attendance')
@endif

{{-- Year to date --}}
<h2 class="mb-2 text-xs font-bold uppercase tracking-wider text-slate-500">{{ $ytd['year'] }} so far</h2>
<div class="mb-6 grid grid-cols-2 gap-3 lg:grid-cols-4">
    <div class="rounded-xl border border-slate-200 bg-white p-4">
        <div class="text-xs font-semibold text-slate-500"><x-ui.term term="gross">Gross pay</x-ui.term></div>
        <div class="mt-1 text-lg font-bold tabular-nums text-slate-900 sm:text-xl">K {{ number_format($ytd['gross_pay'], 2) }}</div>
    </div>
    <div class="rounded-xl border border-slate-200 bg-white p-4">
        <div class="text-xs font-semibold text-slate-500"><x-ui.term term="paye" align="right">PAYE paid</x-ui.term></div>
        <div class="mt-1 text-lg font-bold tabular-nums text-rose-700 sm:text-xl">K {{ number_format($ytd['paye'], 2) }}</div>
    </div>
    <div class="rounded-xl border border-slate-200 bg-white p-4">
        <div class="text-xs font-semibold text-slate-500"><x-ui.term term="napsa">NAPSA</x-ui.term></div>
        <div class="mt-1 text-lg font-bold tabular-nums text-slate-900 sm:text-xl">K {{ number_format($ytd['napsa_employee'], 2) }}</div>
    </div>
    <div class="rounded-xl border border-teal-200 bg-teal-50 p-4">
        <div class="text-xs font-semibold text-teal-700"><x-ui.term term="net" align="right">Net pay</x-ui.term></div>
        <div class="mt-1 text-lg font-bold tabular-nums text-teal-800 sm:text-xl">K {{ number_format($ytd['net_pay'], 2) }}</div>
    </div>
</div>

{{-- Quick Navigation Cards to Dedicated Portal Pages --}}
<div class="mb-6 grid grid-cols-2 gap-3 lg:grid-cols-4">
    <a href="{{ route('portal.payslips') }}" class="group bg-white rounded-xl border border-slate-200 hover:border-accent p-4 sm:p-5 transition flex flex-col justify-between">
        <div>
            <div class="inline-flex h-10 w-10 items-center justify-center rounded-lg bg-sky-50 text-navy-700 border border-sky-200/80 mb-3">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l3.5-2 3.5 2 3.5-2 3.5 2z"/></svg>
            </div>
            <h2 class="text-base font-bold text-slate-900 group-hover:text-navy-700">Payslips</h2>
            <p class="text-xs text-slate-500 mt-1 tabular-nums">{{ $payslips->count() }} approved {{ Str::plural('payslip', $payslips->count()) }} &amp; P9 tax summary</p>
        </div>
        <span class="mt-4 text-xs font-semibold text-teal-700 group-hover:underline">View payslips →</span>
    </a>

    <a href="{{ route('portal.leave') }}" class="group bg-white rounded-xl border border-slate-200 hover:border-accent p-4 sm:p-5 transition flex flex-col justify-between">
        <div>
            <div class="inline-flex h-10 w-10 items-center justify-center rounded-lg bg-sky-50 text-navy-700 border border-sky-200/80 mb-3">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
            </div>
            <h2 class="text-base font-bold text-slate-900 group-hover:text-navy-700">Leave</h2>
            <p class="text-xs text-slate-500 mt-1 tabular-nums">{{ number_format($employee->annual_leave_balance, 1) }}d balance{{ $leavePendingCount > 0 ? " · {$leavePendingCount} pending" : '' }}</p>
        </div>
        <span class="mt-4 text-xs font-semibold text-teal-700 group-hover:underline">Manage leave →</span>
    </a>

    <a href="{{ route('portal.documents') }}" class="group bg-white rounded-xl border {{ $pendingDocsCount > 0 ? 'border-amber-300' : 'border-slate-200' }} hover:border-accent p-4 sm:p-5 transition flex flex-col justify-between">
        <div>
            <div class="inline-flex h-10 w-10 items-center justify-center rounded-lg {{ $pendingDocsCount > 0 ? 'bg-amber-50 text-amber-700 border-amber-200' : 'bg-sky-50 text-navy-700 border-sky-200/80' }} border mb-3">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
            </div>
            <h2 class="text-base font-bold text-slate-900 group-hover:text-navy-700">Documents</h2>
            <p class="text-xs text-slate-500 mt-1">{{ $pendingDocsCount > 0 ? "{$pendingDocsCount} action required" : 'Uploads & signed contracts' }}</p>
        </div>
        <span class="mt-4 text-xs font-semibold text-teal-700 group-hover:underline">Open documents →</span>
    </a>

    <a href="{{ route('portal.requests') }}" class="group bg-white rounded-xl border border-slate-200 hover:border-accent p-4 sm:p-5 transition flex flex-col justify-between">
        <div>
            <div class="inline-flex h-10 w-10 items-center justify-center rounded-lg bg-sky-50 text-navy-700 border border-sky-200/80 mb-3">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/></svg>
            </div>
            <h2 class="text-base font-bold text-slate-900 group-hover:text-navy-700">Requests</h2>
            <p class="text-xs text-slate-500 mt-1">Bank changes &amp; salary advances{{ $activeLoansCount > 0 ? " ({$activeLoansCount})" : '' }}</p>
        </div>
        <span class="mt-4 text-xs font-semibold text-teal-700 group-hover:underline">Open requests →</span>
    </a>
</div>

<p class="text-center text-xs text-slate-400 sm:text-left">
    Need your yearly tax summary (<x-ui.term term="p9" />)? <a href="{{ route('portal.p9', $ytd['year']) }}" class="font-semibold text-teal-700 hover:underline">Download your {{ $ytd['year'] }} P9</a>
</p>
@endsection
