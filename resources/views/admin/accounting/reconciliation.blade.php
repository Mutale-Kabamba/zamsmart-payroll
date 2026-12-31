@extends('layouts.app')
@section('title', 'Statutory Reconciliation — ZamSmart Payroll')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">ZRA, NAPSA &amp; NHIMA Reconciliation ({{ $run->period }})</h1>
            <p class="text-sm text-slate-500">Compare payroll-calculated statutory totals against amounts recorded as paid in the Compliance Centre.</p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('compliance.index') }}" class="rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">Compliance Centre</a>
            <a href="{{ route('accounting.index') }}" class="rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">Back to Accounting</a>
        </div>
    </div>

    <div class="rounded-xl border border-slate-200 bg-white overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="border-b border-slate-100 text-left text-xs uppercase text-slate-400">
                <tr>
                    <th class="px-4 py-3">Authority / Agency</th>
                    <th class="px-4 py-3 text-right">Payroll Calculated (ZMW)</th>
                    <th class="px-4 py-3 text-right">Recorded Paid (ZMW)</th>
                    <th class="px-4 py-3 text-right">Variance (ZMW)</th>
                    <th class="px-4 py-3">Filing Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach($rows as $row)
                    <tr>
                        <td class="px-4 py-3 font-semibold text-slate-900">{{ $row['agency'] }}</td>
                        <td class="px-4 py-3 text-right">{{ number_format($row['calculated'], 2) }}</td>
                        <td class="px-4 py-3 text-right">{{ number_format($row['paid'], 2) }}</td>
                        <td class="px-4 py-3 text-right font-bold {{ abs($row['variance']) < 0.01 ? 'text-emerald-700' : 'text-amber-700' }}">
                            {{ number_format($row['variance'], 2) }}
                        </td>
                        <td class="px-4 py-3">
                            <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $row['status'] === 'Reconciled' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' }}">
                                {{ $row['status'] }}
                            </span>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <p class="text-xs text-slate-500">
        Tip: Upload exported CSV returns directly to ZRA, NAPSA, and NHIMA portals — <strong>do not open and re-save them in Excel</strong>, as Excel strips leading zeros from TPIN, NRC, and SSN numbers.
    </p>
</div>
@endsection
