@extends('layouts.app')
@section('title', 'Payroll Runs — ZamSmart Payroll')

@section('content')
<div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 mb-6 text-center md:text-left">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Monthly Payroll Runs</h1>
        <p class="text-sm text-slate-500">Draft, audit anomalies, approve, dispatch payslips, and export statutory returns.</p>
    </div>

    <div class="flex flex-wrap items-center justify-center gap-2 mx-auto md:mx-0" x-data>
        <form method="POST" action="{{ route('payroll.store') }}" class="flex flex-wrap items-center justify-center gap-2 bg-white p-2 rounded-xl border border-slate-200">
            @csrf
            <input type="month" name="period" value="{{ now()->format('Y-m') }}" required class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
            @if($hasUsd)
                <label class="flex items-center gap-1.5 text-xs font-semibold text-slate-600">K per USD
                    <input type="number" name="exchange_rate" step="0.0001" min="0.01" required value="{{ old('exchange_rate', $lastRate) }}" placeholder="e.g. 26.85" class="w-24 rounded-lg border border-slate-300 px-2 py-1.5 text-sm font-normal">
                </label>
            @endif
            <button type="submit" class="px-4 py-1.5 rounded-lg bg-teal-600 hover:bg-teal-700 text-white text-sm font-semibold">+ Generate Draft</button>
        </form>
        <button type="button" @click="$dispatch('open-offcycle')" class="px-4 py-2 rounded-xl border border-slate-300 bg-white text-slate-700 text-sm font-semibold hover:bg-slate-50">+ Off-cycle run</button>
    </div>
</div>

@error('period')<div class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ $message }}</div>@enderror

{{-- Off-cycle run: bonus, arrears or final dues paid outside the regular monthly payroll --}}
<div x-data="{ open: {{ old('run_type') && old('run_type') !== 'regular' ? 'true' : 'false' }}, all: true }" @open-offcycle.window="open = true" x-show="open" x-cloak class="mb-6 bg-white rounded-xl border border-accent/40 p-5">
    <form method="POST" action="{{ route('payroll.store') }}" class="space-y-4">
        @csrf
        <div class="flex items-start justify-between gap-3">
            <div>
                <h2 class="text-base font-bold text-slate-900">New off-cycle run</h2>
                <p class="text-xs text-slate-500">For a bonus, salary arrears or final dues after the month's regular payroll is approved. Basic salary is not paid again; PAYE and NAPSA are worked out on the month's combined pay, less what was already deducted.</p>
            </div>
            <button type="button" @click="open = false" class="text-slate-400 hover:text-slate-600" aria-label="Close">✕</button>
        </div>
        <div class="grid gap-3 sm:grid-cols-4">
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Type</label>
                <select name="run_type" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    @foreach(\App\Models\PayrollRun::RUN_TYPES as $key => $label)
                        @continue($key === 'regular')
                        <option value="{{ $key }}" @selected(old('run_type') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Month</label>
                <input type="month" name="period" value="{{ old('period', now()->format('Y-m')) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Pay date</label>
                <input type="date" name="pay_date" value="{{ old('pay_date') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            @if($hasUsd)
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Exchange rate (K per USD)</label>
                    <input type="number" name="exchange_rate" step="0.0001" min="0.01" value="{{ old('exchange_rate', $lastRate) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
            @endif
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Name <span class="font-normal text-slate-400">(optional)</span></label>
                <input name="label" value="{{ old('label') }}" placeholder="e.g. Christmas bonus" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
        </div>
        <div>
            <label class="flex items-center gap-2 text-sm text-slate-700"><input type="checkbox" x-model="all"> Include all active employees</label>
            <div x-show="! all" class="mt-2 grid gap-1 sm:grid-cols-3 max-h-48 overflow-y-auto rounded-lg border border-slate-200 p-3">
                @foreach($employees as $employee)
                    <label class="flex items-center gap-2 text-xs text-slate-700">
                        <input type="checkbox" name="employee_ids[]" value="{{ $employee->id }}" :disabled="all" @checked(in_array($employee->id, old('employee_ids', [])))>
                        {{ $employee->full_name }} <span class="text-slate-400">{{ $employee->staff_no }}</span>
                    </label>
                @endforeach
            </div>
        </div>
        <button class="px-4 py-2 rounded-lg bg-navy hover:bg-navy-800 text-white text-sm font-semibold">Create off-cycle run</button>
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
                    <td class="px-4 py-3">
                        <div class="font-bold text-slate-900">{{ $run->period }}</div>
                        @if($run->isOffCycle())<div class="text-xs text-accent font-semibold">{{ $run->label ?: $run->typeLabel() }} #{{ $run->sequence }}</div>@endif
                        @if($run->revision > 0)<div class="text-[11px] text-slate-400">Revision {{ $run->revision }}</div>@endif
                    </td>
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
