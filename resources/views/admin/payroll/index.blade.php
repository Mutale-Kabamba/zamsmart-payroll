@extends('layouts.app')
@section('title', 'Payroll Runs — ZamSmart Payroll')

@section('content')
<x-ui.page-header title="Monthly Payroll Runs" subtitle="Draft, audit anomalies, approve, dispatch payslips, and export statutory returns.">
    <x-slot:actions>
        <x-ui.button type="button" variant="secondary" x-data @click="$dispatch('open-offcycle')">+ Off-cycle run</x-ui.button>
    </x-slot:actions>
</x-ui.page-header>

<x-ui.card class="mb-6" :padding="false">
    <form method="POST" action="{{ route('payroll.store') }}" class="flex flex-col gap-3 p-4 sm:flex-row sm:flex-wrap sm:items-end sm:p-5">
        @csrf
        <div class="sm:mr-auto">
            <h2 class="text-sm font-bold text-slate-900">Start a new month</h2>
            <p class="mt-0.5 max-w-md text-xs text-slate-500">Creates a draft for all active staff with PAYE, NAPSA and NHIMA worked out. Nothing is paid or sent until it's approved.</p>
        </div>
        <x-ui.input type="month" name="period" label="Payroll month" :value="now()->format('Y-m')" required class="sm:w-44" />
        @if($hasUsd)
            <x-ui.input type="number" name="exchange_rate" label="Kwacha per USD" :value="$lastRate" step="0.0001" min="0.01" required placeholder="e.g. 26.85" class="sm:w-36" />
        @endif
        <x-ui.button loading-text="Generating…" class="sm:mb-px">Generate Draft</x-ui.button>
    </form>
</x-ui.card>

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

@if($runs->isEmpty())
    <x-ui.card>
        <x-ui.empty-state icon="payroll" title="No payroll runs yet">
            Pick a month above and click <strong>Generate Draft</strong>. You can review and change every figure before anything is approved.
        </x-ui.empty-state>
    </x-ui.card>
@else
    <x-ui.table>
        <x-slot:head>
            <th scope="col" class="px-4 py-3">Period</th>
            <th scope="col" class="px-4 py-3">Pay date</th>
            <th scope="col" class="px-4 py-3">Status</th>
            <th scope="col" class="px-4 py-3 text-right">Staff</th>
            <th scope="col" class="px-4 py-3 text-right">Gross (ZMW)</th>
            <th scope="col" class="px-4 py-3 text-right">PAYE</th>
            <th scope="col" class="px-4 py-3 text-right">Net Pay</th>
            <th scope="col" class="px-4 py-3 text-center">Alerts</th>
            <th scope="col" class="px-4 py-3 text-right"><span class="sr-only">Action</span></th>
        </x-slot:head>
        @foreach($runs as $run)
            <tr class="group hover:bg-slate-50/70">
                <td class="px-4 py-3">
                    <a href="{{ route('payroll.show', $run) }}" class="font-bold text-slate-900 hover:text-teal-700">{{ $run->period }}</a>
                    @if($run->isOffCycle())<div class="text-xs font-semibold text-accent">{{ $run->label ?: $run->typeLabel() }} #{{ $run->sequence }}</div>@endif
                    @if($run->revision > 0)<div class="text-[11px] text-slate-400">Revision {{ $run->revision }}</div>@endif
                </td>
                <td class="px-4 py-3 whitespace-nowrap text-slate-600">{{ $run->pay_date->format('d M Y') }}</td>
                <td class="px-4 py-3"><x-ui.badge :status="$run->status" dot /></td>
                <td class="px-4 py-3 text-right tabular-nums">{{ $run->items_count }}</td>
                <td class="px-4 py-3 text-right tabular-nums">{{ number_format($run->total_gross, 2) }}</td>
                <td class="px-4 py-3 text-right tabular-nums">{{ number_format($run->total_paye, 2) }}</td>
                <td class="px-4 py-3 text-right font-semibold tabular-nums text-teal-700">{{ number_format($run->total_net, 2) }}</td>
                <td class="px-4 py-3 text-center">
                    @if($run->open_anomalies_count > 0)
                        <x-ui.badge tone="amber">{{ $run->open_anomalies_count }} open</x-ui.badge>
                    @else
                        <span class="text-xs font-medium text-emerald-600">Clear</span>
                    @endif
                </td>
                <td class="px-4 py-3 text-right">
                    <a href="{{ route('payroll.show', $run) }}" class="whitespace-nowrap font-semibold text-teal-700 hover:underline">Manage →</a>
                </td>
            </tr>
        @endforeach
    </x-ui.table>
@endif
@endsection
