@extends('layouts.app')
@section('title', "Payroll {$run->period} — ZamSmart Payroll")

@section('content')
<div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 mb-6">
    <div>
        <div class="flex items-center gap-3">
            <h1 class="text-2xl font-bold text-slate-900">Payroll Run: {{ $run->period }}</h1>
            <span class="px-2.5 py-1 rounded-full text-xs font-bold
                {{ $run->status === 'paid' ? 'bg-emerald-100 text-emerald-700' : ($run->status === 'approved' ? 'bg-teal-100 text-teal-700' : 'bg-amber-100 text-amber-700') }}">
                {{ strtoupper($run->status) }}
            </span>
        </div>
        <p class="text-sm text-slate-500 mt-1">Pay Date: {{ $run->pay_date->format('d M Y') }} • Rule Set: {{ $run->statutoryRuleVersion->name }}</p>
    </div>

    <div class="flex flex-wrap items-center gap-2">
        @if(!$run->isLocked())
            <form method="POST" action="{{ route('payroll.approve', $run) }}">
                @csrf
                <button type="submit" class="px-4 py-2 rounded-lg bg-teal-600 hover:bg-teal-700 text-white text-sm font-semibold">
                    Approve & Lock Payroll
                </button>
            </form>
        @elseif($run->status === 'approved')
            <form method="POST" action="{{ route('payroll.mark-paid', $run) }}">
                @csrf
                <button type="submit" class="px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold">
                    Mark as Paid
                </button>
            </form>
        @endif

        <form method="POST" action="{{ route('payroll.email-all', $run) }}">
            @csrf
            <button type="submit" class="px-4 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-sm font-medium">
                Email All Payslips
            </button>
        </form>
    </div>
</div>

{{-- Totals KPI Strip --}}
<div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-3 mb-6">
    <div class="bg-white rounded-xl border border-slate-200 p-4">
        <div class="text-[11px] uppercase font-semibold text-slate-500">Total Gross</div>
        <div class="text-lg font-bold text-slate-900 tabular-nums mt-1">K {{ number_format($run->total_gross, 2) }}</div>
    </div>
    <div class="bg-white rounded-xl border border-slate-200 p-4">
        <div class="text-[11px] uppercase font-semibold text-slate-500">ZRA PAYE</div>
        <div class="text-lg font-bold text-slate-900 tabular-nums mt-1">K {{ number_format($run->total_paye, 2) }}</div>
    </div>
    <div class="bg-white rounded-xl border border-slate-200 p-4">
        <div class="text-[11px] uppercase font-semibold text-slate-500">NAPSA (10%)</div>
        <div class="text-lg font-bold text-slate-900 tabular-nums mt-1">K {{ number_format($run->total_napsa_employee + $run->total_napsa_employer, 2) }}</div>
    </div>
    <div class="bg-white rounded-xl border border-slate-200 p-4">
        <div class="text-[11px] uppercase font-semibold text-slate-500">NHIMA (2%)</div>
        <div class="text-lg font-bold text-slate-900 tabular-nums mt-1">K {{ number_format($run->total_nhima_employee + $run->total_nhima_employer, 2) }}</div>
    </div>
    <div class="bg-teal-50 rounded-xl border border-teal-200 p-4">
        <div class="text-[11px] uppercase font-semibold text-teal-700">Total Net Pay</div>
        <div class="text-lg font-bold text-teal-800 tabular-nums mt-1">K {{ number_format($run->total_net, 2) }}</div>
    </div>
    <div class="bg-white rounded-xl border border-slate-200 p-4">
        <div class="text-[11px] uppercase font-semibold text-slate-500">Employer Cost</div>
        <div class="text-lg font-bold text-slate-900 tabular-nums mt-1">K {{ number_format($run->total_employer_cost, 2) }}</div>
    </div>
</div>

{{-- Statutory Exports Bar --}}
<div class="bg-white rounded-xl border border-slate-200 p-4 mb-6 flex flex-wrap items-center justify-between gap-3">
    <div class="text-sm font-semibold text-slate-800">Statutory Return & Bank Exports (Excel-ready CSV)</div>
    <div class="flex flex-wrap gap-2 text-xs font-semibold">
        <a href="{{ route('payroll.export', [$run, 'zra-paye']) }}" class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-800">↓ ZRA PAYE Return</a>
        <a href="{{ route('payroll.export', [$run, 'napsa']) }}" class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-800">↓ NAPSA Schedule</a>
        <a href="{{ route('payroll.export', [$run, 'nhima']) }}" class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-800">↓ NHIMA Schedule</a>
        <a href="{{ route('payroll.export', [$run, 'bank-batch']) }}" class="px-3 py-1.5 rounded-lg bg-teal-50 hover:bg-teal-100 text-teal-800 border border-teal-200">↓ Bank Payment Batch</a>
    </div>
</div>

{{-- Smart Compliance & Anomaly Alerts --}}
@if($run->anomalyFlags->isNotEmpty())
<div class="bg-white rounded-xl border border-slate-200 p-5 mb-6">
    <h2 class="text-base font-bold text-slate-900 mb-3">Smart Compliance & Anomaly Checks ({{ $run->anomalyFlags->whereNull('resolved_at')->count() }} open)</h2>
    <div class="space-y-3">
        @foreach($run->anomalyFlags as $flag)
            <div class="p-3.5 rounded-lg border {{ $flag->resolved_at ? 'bg-slate-50 border-slate-200 opacity-75' : ($flag->severity === 'blocker' ? 'bg-rose-50 border-rose-200' : ($flag->severity === 'warning' ? 'bg-amber-50 border-amber-200' : 'bg-sky-50 border-sky-200')) }}">
                <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase
                                {{ $flag->severity === 'blocker' ? 'bg-rose-600 text-white' : ($flag->severity === 'warning' ? 'bg-amber-600 text-white' : 'bg-sky-600 text-white') }}">
                                {{ $flag->severity }}
                            </span>
                            <span class="font-semibold text-sm text-slate-900">{{ $flag->title }}</span>
                            @if($flag->resolved_at)
                                <span class="text-xs text-emerald-700 font-semibold">✓ Resolved</span>
                            @endif
                        </div>
                        <p class="text-xs text-slate-700 mt-1">{{ $flag->message }}</p>
                        @if($flag->resolution_note)
                            <p class="text-xs text-slate-500 mt-1 italic">Note: "{{ $flag->resolution_note }}"</p>
                        @endif
                    </div>

                    @if(!$flag->resolved_at)
                        <form method="POST" action="{{ route('anomalies.resolve', $flag) }}" class="flex items-center gap-2 shrink-0">
                            @csrf
                            <input name="resolution_note" placeholder="Audit resolution note..." required class="rounded-lg border border-slate-300 bg-white px-2.5 py-1 text-xs w-52">
                            <button type="submit" class="px-3 py-1 rounded-lg bg-slate-800 text-white text-xs font-semibold hover:bg-slate-900">Resolve</button>
                        </form>
                    @endif
                </div>
            </div>
        @endforeach
    </div>
</div>
@endif

{{-- Payroll Register --}}
<div class="bg-white rounded-xl border border-slate-200 overflow-x-auto">
    <table class="w-full text-xs text-left">
        <thead class="bg-slate-50 uppercase text-slate-500 border-b border-slate-200">
            <tr>
                <th class="px-4 py-3">Employee</th>
                <th class="px-3 py-3 text-right">Basic</th>
                <th class="px-3 py-3 text-right">Allowances / OT / Bonus</th>
                <th class="px-3 py-3 text-right">Gross</th>
                <th class="px-3 py-3 text-right">PAYE</th>
                <th class="px-3 py-3 text-right">NAPSA (5%)</th>
                <th class="px-3 py-3 text-right">NHIMA (1%)</th>
                <th class="px-3 py-3 text-right">Other Ded.</th>
                <th class="px-3 py-3 text-right">Net Pay</th>
                <th class="px-4 py-3 text-right">Payslip & Dispatch</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @foreach($run->items as $item)
                <tr class="hover:bg-slate-50/70">
                    <td class="px-4 py-3">
                        <div class="font-semibold text-slate-900 text-sm">{{ $item->employee->full_name }}</div>
                        <div class="text-[11px] text-slate-500">{{ $item->employee->staff_no }} • {{ $item->employee->job_title }}</div>
                        @if($item->gratuity_accrual > 0)
                            <div class="text-[10px] text-indigo-600">Gratuity accrual: K {{ number_format($item->gratuity_accrual, 2) }}</div>
                        @endif
                    </td>
                    <td class="px-3 py-3 text-right tabular-nums">{{ number_format($item->basic_salary, 2) }}</td>
                    <td class="px-3 py-3 text-right tabular-nums">
                        {{ number_format($item->housing_allowance + $item->transport_allowance + $item->other_taxable_allowances + $item->overtime_pay + $item->bonus, 2) }}
                    </td>
                    <td class="px-3 py-3 text-right font-semibold tabular-nums">{{ number_format($item->gross_pay, 2) }}</td>
                    <td class="px-3 py-3 text-right tabular-nums text-rose-700">{{ number_format($item->paye, 2) }}</td>
                    <td class="px-3 py-3 text-right tabular-nums">{{ number_format($item->napsa_employee, 2) }}</td>
                    <td class="px-3 py-3 text-right tabular-nums">{{ number_format($item->nhima_employee, 2) }}</td>
                    <td class="px-3 py-3 text-right tabular-nums">{{ number_format($item->voluntary_deductions_total, 2) }}</td>
                    <td class="px-3 py-3 text-right font-bold text-teal-700 text-sm tabular-nums">{{ number_format($item->net_pay, 2) }}</td>
                    <td class="px-4 py-3 text-right whitespace-nowrap space-x-1">
                        <a href="{{ route('payslips.download', $item) }}" class="inline-block px-2 py-1 rounded bg-slate-100 hover:bg-slate-200 text-slate-800 font-semibold">PDF</a>
                        <form method="POST" action="{{ route('payroll.items.email', $item) }}" class="inline">
                            @csrf
                            <button type="submit" class="px-2 py-1 rounded bg-sky-50 hover:bg-sky-100 text-sky-700 font-semibold">Email</button>
                        </form>
                        @if(!empty($whatsappLinks[$item->id]))
                            <a href="{{ route('payroll.items.whatsapp', $item) }}" target="_blank" class="inline-block px-2 py-1 rounded bg-emerald-50 hover:bg-emerald-100 text-emerald-700 font-semibold">WhatsApp</a>
                        @endif
                    </td>
                </tr>

                @if(!$run->isLocked())
                    <tr class="bg-slate-50/50">
                        <td colspan="10" class="px-4 py-2">
                            <form method="POST" action="{{ route('payroll.items.update', $item) }}" class="flex flex-wrap items-center gap-3 text-[11px]">
                                @csrf @method('PATCH')
                                <span class="font-semibold text-slate-600">Adjust {{ $item->employee->first_name }}:</span>
                                <label class="flex items-center gap-1">Unpaid Leave (d):
                                    <input type="number" step="0.5" min="0" name="unpaid_leave_days" value="{{ $item->unpaid_leave_days }}" class="w-16 rounded border border-slate-300 px-1.5 py-0.5 bg-white">
                                </label>
                                <label class="flex items-center gap-1">OT 1.5x (h):
                                    <input type="number" step="0.5" min="0" name="overtime_normal_hours" value="{{ $item->overtime_normal_hours }}" class="w-16 rounded border border-slate-300 px-1.5 py-0.5 bg-white">
                                </label>
                                <label class="flex items-center gap-1">OT 2.0x (h):
                                    <input type="number" step="0.5" min="0" name="overtime_holiday_hours" value="{{ $item->overtime_holiday_hours }}" class="w-16 rounded border border-slate-300 px-1.5 py-0.5 bg-white">
                                </label>
                                <label class="flex items-center gap-1">Bonus (ZMW):
                                    <input type="number" step="10" min="0" name="bonus" value="{{ $item->bonus }}" class="w-24 rounded border border-slate-300 px-1.5 py-0.5 bg-white">
                                </label>
                                <button type="submit" class="px-2.5 py-1 rounded bg-slate-800 text-white font-semibold hover:bg-slate-900">Recalculate</button>
                            </form>
                        </td>
                    </tr>
                @endif
            @endforeach
        </tbody>
    </table>
</div>
@endsection
