@extends('layouts.app')
@section('title', 'Month-End Liabilities — ZamSmart Payroll')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">Gratuity &amp; Leave Liability Schedules ({{ $run->period }})</h1>
            <p class="text-sm text-slate-500">
                Status: <strong>{{ $schedule['provisional'] ? 'Provisional (Draft Run)' : 'Final (Locked Run)' }}</strong> &bull;
                Leave provision is automatically valued at each employee's current daily rate.
            </p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('accounting.liabilities.csv', $run) }}" class="rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">↓ Export CSV</a>
            <a href="{{ route('accounting.approval-pack', $run) }}" class="rounded-lg bg-teal-600 hover:bg-teal-700 text-white px-3.5 py-2 text-xs font-semibold">Approval Pack PDF</a>
            <a href="{{ route('accounting.index') }}" class="rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">Back to Accounting</a>
        </div>
    </div>

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
        <div class="rounded-xl border border-slate-200 bg-white p-4">
            <div class="text-xs font-semibold uppercase tracking-wider text-slate-400">Gratuity Closing</div>
            <div class="text-2xl font-bold text-slate-900 mt-1">K {{ number_format($schedule['totals']['gratuity_closing'], 2) }}</div>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4">
            <div class="text-xs font-semibold uppercase tracking-wider text-slate-400">Gratuity Accrued (Mo)</div>
            <div class="text-2xl font-bold text-teal-700 mt-1">K {{ number_format($schedule['totals']['gratuity_accrued'], 2) }}</div>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4">
            <div class="text-xs font-semibold uppercase tracking-wider text-slate-400">Leave Closing Days</div>
            <div class="text-2xl font-bold text-slate-900 mt-1">{{ number_format($schedule['totals']['leave_closing_days'], 1) }} d</div>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4">
            <div class="text-xs font-semibold uppercase tracking-wider text-slate-400">Leave Provision (ZMW)</div>
            <div class="text-2xl font-bold text-sky-700 mt-1">K {{ number_format($schedule['totals']['leave_closing_zmw'], 2) }}</div>
        </div>
    </div>

    <div class="rounded-xl border border-slate-200 bg-white overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="border-b border-slate-100 text-left text-xs uppercase text-slate-400">
                <tr>
                    <th class="px-4 py-3">Employee</th>
                    <th class="px-3 py-3 text-right">Grat. Opening</th>
                    <th class="px-3 py-3 text-right">Grat. Accrued</th>
                    <th class="px-3 py-3 text-right">Grat. Closing</th>
                    <th class="px-3 py-3 text-right">Leave Open (d)</th>
                    <th class="px-3 py-3 text-right">Accrued (d)</th>
                    <th class="px-3 py-3 text-right">Taken (d)</th>
                    <th class="px-3 py-3 text-right">Close (d)</th>
                    <th class="px-3 py-3 text-right">Daily Rate</th>
                    <th class="px-4 py-3 text-right">Leave Prov. (K)</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($schedule['rows'] as $row)
                    <tr>
                        <td class="px-4 py-2.5 font-semibold text-slate-900">{{ $row['employee_name'] }} <span class="text-xs font-normal text-slate-400">{{ $row['staff_no'] }}</span></td>
                        <td class="px-3 py-2.5 text-right">{{ number_format($row['gratuity_opening'], 2) }}</td>
                        <td class="px-3 py-2.5 text-right">{{ number_format($row['gratuity_accrued'], 2) }}</td>
                        <td class="px-3 py-2.5 text-right font-semibold">{{ number_format($row['gratuity_closing'], 2) }}</td>
                        <td class="px-3 py-2.5 text-right">{{ number_format($row['leave_opening_days'], 1) }}</td>
                        <td class="px-3 py-2.5 text-right">{{ number_format($row['leave_accrued_days'], 1) }}</td>
                        <td class="px-3 py-2.5 text-right">{{ number_format($row['leave_taken_days'], 1) }}</td>
                        <td class="px-3 py-2.5 text-right font-semibold">{{ number_format($row['leave_closing_days'], 1) }}</td>
                        <td class="px-3 py-2.5 text-right">{{ number_format($row['daily_rate'], 2) }}</td>
                        <td class="px-4 py-2.5 text-right font-semibold text-sky-700">{{ number_format($row['leave_closing_zmw'], 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
