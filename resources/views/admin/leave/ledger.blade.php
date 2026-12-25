@extends('layouts.app')
@section('title', 'Leave history — ZamSmart Payroll')

@section('content')
<div class="mb-6 text-center sm:text-left">
    <a href="{{ route('leave.index', ['tab' => 'balances']) }}" class="text-xs font-semibold text-teal-700 hover:underline">← Leave</a>
    <h1 class="text-2xl font-bold text-slate-900 mt-1">{{ $employee->full_name }}</h1>
    <p class="text-sm text-slate-500">{{ $employee->job_title }} • {{ $employee->staff_no }}</p>
</div>

<div class="grid gap-3 grid-cols-2 sm:grid-cols-4 mb-6">
    @foreach($balances as $row)
        @continue($row['balance'] === null)
        <div class="rounded-xl border border-slate-200 bg-white p-4 text-center sm:text-left">
            <div class="text-xs font-semibold uppercase tracking-wider text-slate-400">{{ $row['type']->name }}</div>
            <div class="text-2xl font-bold {{ $row['balance'] < 0 ? 'text-red-600' : 'text-navy' }}">{{ rtrim(rtrim(number_format($row['balance'], 1), '0'), '.') }}</div>
            @if($row['pending'] > 0)<div class="text-[11px] text-amber-700">{{ rtrim(rtrim(number_format($row['pending'], 1), '0'), '.') }} waiting</div>@endif
        </div>
    @endforeach
</div>

<div class="bg-white rounded-xl border border-slate-200 overflow-x-auto">
    <table class="w-full text-sm text-left">
        <thead class="bg-slate-50 text-xs uppercase text-slate-500 border-b border-slate-200">
            <tr><th class="px-4 py-3">Date</th><th class="px-4 py-3">Leave</th><th class="px-4 py-3">What</th><th class="px-4 py-3 text-right">Days</th><th class="px-4 py-3 text-right">Balance</th><th class="px-4 py-3">By</th></tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse($entries as $entry)
                <tr>
                    <td class="px-4 py-2.5 text-xs text-slate-500 whitespace-nowrap">{{ $entry->created_at->format('d M Y') }}</td>
                    <td class="px-4 py-2.5 text-xs">{{ $typeNames[$entry->leave_type] ?? ucfirst($entry->leave_type) }}</td>
                    <td class="px-4 py-2.5 text-xs">{{ $entry->typeLabel() }}{{ $entry->note ? ' — '.$entry->note : '' }}</td>
                    <td class="px-4 py-2.5 text-right tabular-nums font-semibold {{ $entry->days < 0 ? 'text-rose-700' : 'text-emerald-700' }}">{{ $entry->days > 0 ? '+' : '' }}{{ rtrim(rtrim(number_format($entry->days, 2), '0'), '.') }}</td>
                    <td class="px-4 py-2.5 text-right tabular-nums text-slate-600">{{ $entry->balance_after === null ? '—' : rtrim(rtrim(number_format($entry->balance_after, 2), '0'), '.') }}</td>
                    <td class="px-4 py-2.5 text-xs text-slate-500">{{ $entry->recorder?->name ?? 'System' }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="px-4 py-8 text-center text-slate-500">No leave history yet.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
