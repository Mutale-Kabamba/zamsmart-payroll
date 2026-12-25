@extends('layouts.app')
@section('title', 'My Self-Service Portal — ZamSmart Payroll')

@section('content')
<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6 text-center sm:text-left">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Welcome, {{ $employee->first_name }}</h1>
        <p class="text-sm text-slate-500">{{ $employee->job_title }} ({{ $employee->staff_no }}) • Annual Leave Balance: <strong class="text-teal-700">{{ number_format($employee->annual_leave_balance, 1) }} days</strong></p>
    </div>
    <div class="flex justify-center sm:justify-end">
        <a href="{{ route('portal.p9', $ytd['year']) }}" class="px-4 py-2 rounded-lg bg-teal-600 hover:bg-teal-700 text-white text-sm font-semibold">
            ↓ Download {{ $ytd['year'] }} P9 Tax Summary
        </a>
    </div>
</div>

{{-- In-App Document Prompt Notification (shown immediately upon login) --}}
@if($pendingDocsCount > 0)
    <div role="alert" class="mb-6 rounded-xl border-2 border-amber-300 bg-amber-50 p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 shadow-sm">
        <div class="flex items-start gap-3">
            <span class="inline-flex h-9 w-9 items-center justify-center rounded-lg bg-amber-500 text-white font-bold text-sm shrink-0">{{ $pendingDocsCount }}</span>
            <div class="text-left">
                <p class="text-xs font-bold uppercase tracking-wider text-amber-800">Action Required · Document Upload</p>
                <p class="text-sm font-semibold text-amber-950 mt-0.5">
                    You have {{ $pendingDocsCount }} required {{ Str::plural('document', $pendingDocsCount) }} waiting to be uploaded for HR.
                </p>
            </div>
        </div>
        <a href="{{ route('portal.documents') }}" class="px-4 py-2 rounded-lg bg-amber-600 hover:bg-amber-700 text-white text-sm font-semibold text-center shrink-0">
            Upload Documents →
        </a>
    </div>
@endif

{{-- YTD KPI Strip --}}
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6 text-center sm:text-left">
    <div class="bg-white rounded-xl border border-slate-200 p-4">
        <div class="text-xs font-semibold uppercase text-slate-500">{{ $ytd['year'] }} YTD Gross</div>
        <div class="text-xl font-bold text-slate-900 tabular-nums mt-1">K {{ number_format($ytd['gross_pay'], 2) }}</div>
    </div>
    <div class="bg-white rounded-xl border border-slate-200 p-4">
        <div class="text-xs font-semibold uppercase text-slate-500">{{ $ytd['year'] }} YTD PAYE Paid</div>
        <div class="text-xl font-bold text-rose-700 tabular-nums mt-1">K {{ number_format($ytd['paye'], 2) }}</div>
    </div>
    <div class="bg-white rounded-xl border border-slate-200 p-4">
        <div class="text-xs font-semibold uppercase text-slate-500">{{ $ytd['year'] }} YTD NAPSA</div>
        <div class="text-xl font-bold text-slate-900 tabular-nums mt-1">K {{ number_format($ytd['napsa_employee'], 2) }}</div>
    </div>
    <div class="bg-teal-50 rounded-xl border border-teal-200 p-4">
        <div class="text-xs font-semibold uppercase text-teal-700">{{ $ytd['year'] }} YTD Net Pay</div>
        <div class="text-xl font-bold text-teal-800 tabular-nums mt-1">K {{ number_format($ytd['net_pay'], 2) }}</div>
    </div>
</div>

@if($attendance)
    @include('portal._attendance')
@endif

{{-- Pending Contract Alert --}}
@if($contracts->where('status', 'sent')->isNotEmpty())
    <div class="mb-6 rounded-xl border-2 border-accent bg-sky-50/70 p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h2 class="text-base font-bold text-navy-900">Your employment contract is ready to sign</h2>
            <p class="text-sm text-slate-600 mt-0.5">Review and sign it online from your Documents page.</p>
        </div>
        <a href="{{ route('portal.documents') }}" class="px-4 py-2 rounded-lg bg-navy-900 hover:bg-navy-700 text-white text-sm font-semibold text-center shrink-0">
            Open Documents →
        </a>
    </div>
@endif

{{-- Quick Navigation Cards to Dedicated Portal Pages --}}
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <a href="{{ route('portal.payslips') }}" class="group bg-white rounded-xl border border-slate-200 hover:border-accent p-5 shadow-sm transition flex flex-col justify-between">
        <div>
            <div class="inline-flex h-10 w-10 items-center justify-center rounded-lg bg-sky-50 text-navy-700 border border-sky-200/80 mb-3">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l3.5-2 3.5 2 3.5-2 3.5 2z"/></svg>
            </div>
            <h2 class="text-base font-bold text-slate-900 group-hover:text-navy-700">Payslips</h2>
            <p class="text-xs text-slate-500 mt-1 tabular-nums">{{ $payslips->count() }} approved {{ Str::plural('payslip', $payslips->count()) }} &amp; P9 tax summary</p>
        </div>
        <span class="mt-4 text-xs font-semibold text-teal-700 group-hover:underline">View payslips →</span>
    </a>

    <a href="{{ route('portal.leave') }}" class="group bg-white rounded-xl border border-slate-200 hover:border-accent p-5 shadow-sm transition flex flex-col justify-between">
        <div>
            <div class="inline-flex h-10 w-10 items-center justify-center rounded-lg bg-sky-50 text-navy-700 border border-sky-200/80 mb-3">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
            </div>
            <h2 class="text-base font-bold text-slate-900 group-hover:text-navy-700">Leave</h2>
            <p class="text-xs text-slate-500 mt-1 tabular-nums">{{ number_format($employee->annual_leave_balance, 1) }}d balance{{ $leavePendingCount > 0 ? " · {$leavePendingCount} pending" : '' }}</p>
        </div>
        <span class="mt-4 text-xs font-semibold text-teal-700 group-hover:underline">Manage leave →</span>
    </a>

    <a href="{{ route('portal.documents') }}" class="group bg-white rounded-xl border {{ $pendingDocsCount > 0 ? 'border-amber-300' : 'border-slate-200' }} hover:border-accent p-5 shadow-sm transition flex flex-col justify-between">
        <div>
            <div class="inline-flex h-10 w-10 items-center justify-center rounded-lg {{ $pendingDocsCount > 0 ? 'bg-amber-50 text-amber-700 border-amber-200' : 'bg-sky-50 text-navy-700 border-sky-200/80' }} border mb-3">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
            </div>
            <h2 class="text-base font-bold text-slate-900 group-hover:text-navy-700">Documents</h2>
            <p class="text-xs text-slate-500 mt-1">{{ $pendingDocsCount > 0 ? "{$pendingDocsCount} action required" : 'Uploads & signed contracts' }}</p>
        </div>
        <span class="mt-4 text-xs font-semibold text-teal-700 group-hover:underline">Open documents →</span>
    </a>

    <a href="{{ route('portal.requests') }}" class="group bg-white rounded-xl border border-slate-200 hover:border-accent p-5 shadow-sm transition flex flex-col justify-between">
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

{{-- Latest Payslips Preview --}}
@if($payslips->isNotEmpty())
<div class="bg-white rounded-xl border border-slate-200 p-6">
    <div class="flex items-center justify-between mb-4">
        <h2 class="text-base font-bold text-slate-900">Latest Payslips</h2>
        <a href="{{ route('portal.payslips') }}" class="text-xs font-semibold text-teal-700 hover:underline">View all →</a>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="text-xs uppercase text-slate-500 border-b border-slate-200">
                <tr>
                    <th class="py-2">Period</th>
                    <th class="py-2 text-right">Net Pay</th>
                    <th class="py-2 text-right">Download</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach($payslips->take(3) as $slip)
                    <tr>
                        <td class="py-3 font-semibold">{{ $slip->payrollRun->period }}</td>
                        <td class="py-3 text-right font-bold text-teal-700 tabular-nums">K {{ number_format($slip->net_pay, 2) }}</td>
                        <td class="py-3 text-right">
                            <a href="{{ route('payslips.download', $slip) }}" class="px-3 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-xs font-semibold text-slate-800">Download PDF</a>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endif
@endsection
