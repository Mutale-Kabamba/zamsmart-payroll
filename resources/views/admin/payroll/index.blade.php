@extends('layouts.app')
@section('title', 'Payroll Runs — ZamSmart Payroll')

@section('content')
<div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 mb-6 text-center md:text-left">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Monthly Payroll Runs</h1>
        <p class="text-sm text-slate-500">Draft, audit anomalies, approve, dispatch payslips, and export statutory returns.</p>
    </div>

    <form method="POST" action="{{ route('payroll.store') }}" class="flex flex-wrap items-center justify-center gap-2 bg-white p-2 rounded-xl border border-slate-200 mx-auto md:mx-0">
        @csrf
        <input type="month" name="period" value="{{ now()->format('Y-m') }}" required class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
        <button type="submit" class="px-4 py-1.5 rounded-lg bg-teal-600 hover:bg-teal-700 text-white text-sm font-semibold">+ Generate Draft</button>
    </form>
</div>

<div class="bg-white rounded-xl border border-slate-200 overflow-x-auto">
    <table class="w-full text-sm text-left">
        <thead class="bg-slate-50 text-xs uppercase text-slate-500 border-b border-slate-200">
            <tr>
                <th class="px-4 py-3">Period</th>
                <th class="px-4 py-3">Pay Date</th>
                <th class="px-4 py-3">Status</th>
                <th class="px-4 py-3 text-right">Staff</th>
                <th class="px-4 py-3 text-right">Gross (ZMW)</th>
                <th class="px-4 py-3 text-right">PAYE</th>
                <th class="px-4 py-3 text-right">Net Pay</th>
                <th class="px-4 py-3 text-center">Alerts</th>
                <th class="px-4 py-3 text-right">Action</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse($runs as $run)
                <tr class="hover:bg-slate-50/70">
                    <td class="px-4 py-3 font-bold text-slate-900">{{ $run->period }}</td>
                    <td class="px-4 py-3 text-slate-600">{{ $run->pay_date->format('d M Y') }}</td>
                    <td class="px-4 py-3">
                        <span class="px-2 py-0.5 rounded-full text-xs font-semibold
                            {{ $run->status === 'paid' ? 'bg-emerald-100 text-emerald-700' : ($run->status === 'approved' ? 'bg-teal-100 text-teal-700' : 'bg-amber-100 text-amber-700') }}">
                            {{ strtoupper($run->status) }}
                        </span>
                    </td>
                    <td class="px-4 py-3 text-right tabular-nums">{{ $run->items_count }}</td>
                    <td class="px-4 py-3 text-right tabular-nums">{{ number_format($run->total_gross, 2) }}</td>
                    <td class="px-4 py-3 text-right tabular-nums">{{ number_format($run->total_paye, 2) }}</td>
                    <td class="px-4 py-3 text-right font-semibold text-teal-700 tabular-nums">{{ number_format($run->total_net, 2) }}</td>
                    <td class="px-4 py-3 text-center">
                        @if($run->open_anomalies_count > 0)
                            <span class="px-2 py-0.5 rounded-full text-xs font-semibold bg-amber-100 text-amber-800">{{ $run->open_anomalies_count }} open</span>
                        @else
                            <span class="text-xs text-emerald-600 font-medium">Clear</span>
                        @endif
                    </td>
                    <td class="px-4 py-3 text-right">
                        <a href="{{ route('payroll.show', $run) }}" class="text-teal-700 font-semibold hover:underline">Manage →</a>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" class="px-4 py-10 text-center text-slate-500">No payroll runs yet. Pick a month above and click <strong>Generate Draft</strong>.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
