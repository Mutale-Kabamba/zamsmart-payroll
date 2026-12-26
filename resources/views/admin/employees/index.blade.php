@extends('layouts.app')
@section('title', 'Employees — ZamSmart Payroll')

@section('content')
<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6 text-center sm:text-left">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Employees & Contracts</h1>
        <p class="text-sm text-slate-500">Manage staff profiles, statutory IDs (TPIN, NAPSA, NHIMA), and active salary contracts.</p>
    </div>
    <div class="flex flex-wrap justify-center sm:justify-end gap-2">
        <a href="{{ route('settings.onboarding.index') }}" class="px-4 py-2 rounded-lg border border-slate-300 bg-white text-slate-700 text-sm font-semibold hover:bg-slate-50">Data &amp; Templates</a>
        <a href="{{ route('employees.import.create') }}" class="px-4 py-2 rounded-lg border border-slate-300 bg-white text-slate-700 text-sm font-semibold hover:bg-slate-50">↑ Import from Excel</a>
        <a href="{{ route('employees.create') }}" class="px-4 py-2 rounded-lg bg-teal-600 text-white text-sm font-semibold hover:bg-teal-700">+ Add Employee</a>
    </div>
</div>

@php $pendingBankChanges = \App\Models\BankDetailChange::where('status', 'pending')->count(); @endphp
@if($pendingBankChanges)
    <a href="{{ route('bank-changes.index') }}" class="mb-4 flex items-center justify-between gap-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800 hover:bg-amber-100">
        <span><strong>{{ $pendingBankChanges }}</strong> payment detail {{ Str::plural('change', $pendingBankChanges) }} waiting for approval.</span>
        <span class="font-semibold shrink-0">Review →</span>
    </a>
@endif

<div class="bg-white rounded-xl border border-slate-200 overflow-x-auto">
    <table class="w-full text-sm text-left">
        <thead class="bg-slate-50 text-xs uppercase text-slate-500 border-b border-slate-200">
            <tr>
                <th class="px-4 py-3">Staff</th>
                <th class="px-4 py-3">Role & Category</th>
                <th class="px-4 py-3">Contract</th>
                <th class="px-4 py-3 text-right">Basic (ZMW)</th>
                <th class="px-4 py-3 text-right">Leave Bal</th>
                <th class="px-4 py-3">Statutory IDs</th>
                <th class="px-4 py-3">Documents</th>
                <th class="px-4 py-3 text-right">Action</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @foreach($employees as $emp)
                <tr class="hover:bg-slate-50/70">
                    <td class="px-4 py-3">
                        <div class="font-semibold text-slate-900">{{ $emp->full_name }}</div>
                        <div class="text-xs text-slate-500">{{ $emp->staff_no }} • {{ $emp->email ?: 'No email' }}</div>
                    </td>
                    <td class="px-4 py-3">
                        <div class="text-slate-800">{{ $emp->job_title }}</div>
                        <div class="text-xs text-slate-500 uppercase">{{ $emp->job_category }}</div>
                    </td>
                    <td class="px-4 py-3">
                        <span class="px-2 py-0.5 rounded-full text-xs font-medium {{ $emp->activeContract?->contract_type === 'fixed_term' ? 'bg-indigo-50 text-indigo-700' : 'bg-slate-100 text-slate-700' }}">
                            {{ str_replace('_', ' ', ucfirst($emp->activeContract?->contract_type ?? 'none')) }}
                        </span>
                        @if($emp->activeContract?->gratuity_rate > 0)
                            <div class="text-[11px] text-indigo-600 mt-0.5">{{ number_format($emp->activeContract->gratuity_rate * 100, 0) }}% Gratuity</div>
                        @endif
                    </td>
                    <td class="px-4 py-3 text-right font-semibold tabular-nums">
                        {{ number_format($emp->activeContract?->basic_salary ?? 0, 2) }}
                    </td>
                    <td class="px-4 py-3 text-right tabular-nums">{{ number_format($emp->annual_leave_balance, 1) }}d</td>
                    <td class="px-4 py-3 text-xs">
                        @if($emp->tpin && $emp->napsa_ssn && $emp->nhima_number)
                            <span class="text-emerald-700 font-medium">Complete</span>
                        @else
                            <span class="text-amber-600 font-medium">Incomplete</span>
                        @endif
                    </td>
                    <td class="px-4 py-3 text-xs whitespace-nowrap">
                        @php
                            $totalDocs = $emp->documents->count();
                            $approvedDocs = $emp->documents->where('status', 'approved')->count();
                            $toReviewDocs = $emp->documents->where('status', 'uploaded')->count();
                        @endphp
                        @if($totalDocs === 0)
                            <span class="text-slate-400">None</span>
                        @else
                            <span class="font-medium {{ $approvedDocs === $totalDocs ? 'text-emerald-700' : 'text-slate-700' }}">
                                {{ $approvedDocs }}/{{ $totalDocs }} verified
                            </span>
                            @if($toReviewDocs > 0)
                                <span class="ml-1 px-1.5 py-0.5 rounded-full bg-sky-100 text-sky-700 text-[10px] font-bold">{{ $toReviewDocs }} review</span>
                            @endif
                        @endif
                    </td>
                    <td class="px-4 py-3 text-right whitespace-nowrap space-x-3">
                        <a href="{{ route('employees.documents.index', $emp) }}" class="text-slate-700 font-medium hover:text-teal-700 hover:underline">Documents</a>
                        <a href="{{ route('employees.contracts.index', $emp) }}" class="text-slate-700 font-medium hover:text-teal-700 hover:underline">Contracts</a>
                        <a href="{{ route('employees.edit', $emp) }}" class="text-teal-700 font-medium hover:underline">Edit</a>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endsection
