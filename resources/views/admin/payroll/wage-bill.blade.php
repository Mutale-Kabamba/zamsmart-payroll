@extends('layouts.app')
@section('title', 'Wage Bill — '.$run->displayName().' — ZamSmart Payroll')

@php $fmt = fn ($v) => number_format((float) $v, 2); @endphp

@section('content')
<div class="mb-6 flex flex-col lg:flex-row lg:items-end justify-between gap-4 print:hidden">
    <div>
        <a href="{{ route('payroll.show', $run) }}" class="text-xs font-semibold text-slate-500 hover:text-navy-900">← Back to {{ $run->displayName() }}</a>
        <div class="flex flex-wrap items-center gap-2 mt-1">
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">Wage Bill Preview</h1>
            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $run->isLocked() ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-800' }}">
                {{ $run->isLocked() ? strtoupper($run->status) : 'DRAFT — NOT APPROVED' }}
            </span>
        </div>
        <p class="text-sm text-slate-500">{{ $company?->name }} • {{ $run->displayName() }} • Pay Date: {{ $run->pay_date->format('d M Y') }}</p>
    </div>
    <div class="flex flex-wrap items-center gap-2">
        <a href="{{ route('payroll.wage-bill.pdf', $run) }}" class="px-4 py-2 rounded-lg bg-navy-900 hover:bg-navy-800 text-white text-xs font-semibold">↓ Download PDF</a>
        <a href="{{ route('payroll.wage-bill.export', [$run, 'format' => 'xlsx']) }}" class="px-4 py-2 rounded-lg bg-teal-600 hover:bg-teal-700 text-white text-xs font-semibold">↓ Download Excel (.xlsx)</a>
        <a href="{{ route('payroll.wage-bill.export', [$run, 'format' => 'csv']) }}" class="px-3 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold">↓ CSV</a>
        <button type="button" onclick="window.print()" class="px-3 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold">Print</button>
    </div>
</div>

{{-- Printable Header --}}
<div class="bg-white rounded-xl border border-slate-200 p-6 mb-6">
    <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-4 border-b border-slate-200 pb-4 mb-4">
        <div>
            <h2 class="text-lg font-bold text-navy-900">{{ $company?->name }}</h2>
            <p class="text-xs text-slate-500 mt-0.5">
                TPIN: {{ $company?->tpin ?: '—' }}
                @if($company?->napsa_employer_no) • NAPSA: {{ $company->napsa_employer_no }} @endif
                @if($company?->nhima_employer_no) • NHIMA: {{ $company->nhima_employer_no }} @endif
            </p>
        </div>
        <div class="text-left sm:text-right text-xs text-slate-600">
            <p class="font-bold text-slate-900">{{ $run->displayName() }} Wage Bill</p>
            <p>Pay Date: {{ $run->pay_date->format('d M Y') }} • Rule Set: {{ $run->statutoryRuleVersion?->name }}</p>
            @if($run->exchange_rate)<p>Exchange Rate: K {{ number_format((float) $run->exchange_rate, 4) }} / USD</p>@endif
        </div>
    </div>

    <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-3 text-xs tabular-nums">
        <div class="rounded-lg bg-slate-50 border border-slate-200 p-3">
            <span class="block text-slate-500 uppercase text-[10px] font-semibold">Employees</span>
            <strong class="text-lg text-navy-900">{{ $totals['headcount'] }}</strong>
        </div>
        <div class="rounded-lg bg-slate-50 border border-slate-200 p-3">
            <span class="block text-slate-500 uppercase text-[10px] font-semibold">Total Gross</span>
            <strong class="text-base text-slate-900">K {{ $fmt($totals['gross']) }}</strong>
        </div>
        <div class="rounded-lg bg-slate-50 border border-slate-200 p-3">
            <span class="block text-slate-500 uppercase text-[10px] font-semibold">Employee Ded.</span>
            <strong class="text-base text-rose-700">K {{ $fmt($totals['total_deductions']) }}</strong>
        </div>
        <div class="rounded-lg bg-emerald-50 border border-emerald-200 p-3">
            <span class="block text-emerald-700 uppercase text-[10px] font-semibold">Total Net Pay</span>
            <strong class="text-base text-emerald-800">K {{ $fmt($totals['net']) }}</strong>
        </div>
        <div class="rounded-lg bg-slate-50 border border-slate-200 p-3">
            <span class="block text-slate-500 uppercase text-[10px] font-semibold">Employer Contrib.</span>
            <strong class="text-base text-slate-900">K {{ $fmt($totals['napsa_er'] + $totals['nhima_er'] + $totals['sdl'] + $totals['wcfcb'] + $totals['benefit_er']) }}</strong>
        </div>
        <div class="rounded-lg bg-navy-900 text-white p-3">
            <span class="block text-accent-light uppercase text-[10px] font-semibold">Total Wage Bill</span>
            <strong class="text-base">K {{ $fmt($totals['employer_cost']) }}</strong>
        </div>
    </div>
</div>

{{-- Detailed Wage Bill Table --}}
<div class="bg-white rounded-xl border border-slate-200 overflow-hidden mb-6">
    <div class="overflow-x-auto">
        <table class="w-full text-[11px] text-left tabular-nums">
            <thead class="bg-navy-900 text-white uppercase tracking-wider">
                <tr>
                    <th class="px-2.5 py-2.5 whitespace-nowrap">Staff No</th>
                    <th class="px-2.5 py-2.5 whitespace-nowrap">Full Name</th>
                    <th class="px-2.5 py-2.5 text-right whitespace-nowrap">Basic</th>
                    <th class="px-2.5 py-2.5 text-right whitespace-nowrap">Housing</th>
                    <th class="px-2.5 py-2.5 text-right whitespace-nowrap">Transp.</th>
                    <th class="px-2.5 py-2.5 text-right whitespace-nowrap">OT</th>
                    <th class="px-2.5 py-2.5 text-right whitespace-nowrap">Other</th>
                    <th class="px-2.5 py-2.5 text-right whitespace-nowrap bg-navy-800">Gross</th>
                    <th class="px-2.5 py-2.5 text-right whitespace-nowrap">PAYE</th>
                    <th class="px-2.5 py-2.5 text-right whitespace-nowrap">NAPSA</th>
                    <th class="px-2.5 py-2.5 text-right whitespace-nowrap">NHIMA</th>
                    <th class="px-2.5 py-2.5 text-right whitespace-nowrap">Vol./Loans</th>
                    <th class="px-2.5 py-2.5 text-right whitespace-nowrap bg-emerald-900">Net Pay</th>
                    <th class="px-2.5 py-2.5 text-right whitespace-nowrap">NAPSA Er</th>
                    <th class="px-2.5 py-2.5 text-right whitespace-nowrap">NHIMA Er</th>
                    <th class="px-2.5 py-2.5 text-right whitespace-nowrap">SDL</th>
                    <th class="px-2.5 py-2.5 text-right whitespace-nowrap">WCFCB</th>
                    <th class="px-2.5 py-2.5 text-right whitespace-nowrap">Ben. Er</th>
                    <th class="px-2.5 py-2.5 text-right whitespace-nowrap bg-accent text-white">Total Cost</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach($rows as $r)
                    <tr class="hover:bg-slate-50">
                        <td class="px-2.5 py-2 font-semibold text-slate-700 whitespace-nowrap">{{ $r['staff_no'] }}</td>
                        <td class="px-2.5 py-2 font-semibold text-slate-900 whitespace-nowrap">
                            {{ $r['full_name'] }}
                            <span class="block text-[10px] font-normal text-slate-400">{{ $r['nrc'] ?: 'No NRC' }}@if($r['tpin']) · {{ $r['tpin'] }}@endif</span>
                        </td>
                        <td class="px-2.5 py-2 text-right whitespace-nowrap">{{ $fmt($r['basic']) }}</td>
                        <td class="px-2.5 py-2 text-right whitespace-nowrap">{{ $fmt($r['housing']) }}</td>
                        <td class="px-2.5 py-2 text-right whitespace-nowrap">{{ $fmt($r['transport']) }}</td>
                        <td class="px-2.5 py-2 text-right whitespace-nowrap">{{ $fmt($r['overtime']) }}</td>
                        <td class="px-2.5 py-2 text-right whitespace-nowrap">{{ $fmt($r['other_earnings']) }}</td>
                        <td class="px-2.5 py-2 text-right whitespace-nowrap font-semibold bg-slate-50">{{ $fmt($r['gross']) }}</td>
                        <td class="px-2.5 py-2 text-right whitespace-nowrap text-rose-700">{{ $fmt($r['paye']) }}</td>
                        <td class="px-2.5 py-2 text-right whitespace-nowrap text-rose-700">{{ $fmt($r['napsa_emp']) }}</td>
                        <td class="px-2.5 py-2 text-right whitespace-nowrap text-rose-700">{{ $fmt($r['nhima_emp']) }}</td>
                        <td class="px-2.5 py-2 text-right whitespace-nowrap text-rose-700">{{ $fmt($r['voluntary']) }}</td>
                        <td class="px-2.5 py-2 text-right whitespace-nowrap font-bold text-emerald-700 bg-emerald-50/40">{{ $fmt($r['net']) }}</td>
                        <td class="px-2.5 py-2 text-right whitespace-nowrap text-slate-600">{{ $fmt($r['napsa_er']) }}</td>
                        <td class="px-2.5 py-2 text-right whitespace-nowrap text-slate-600">{{ $fmt($r['nhima_er']) }}</td>
                        <td class="px-2.5 py-2 text-right whitespace-nowrap text-slate-600">{{ $fmt($r['sdl']) }}</td>
                        <td class="px-2.5 py-2 text-right whitespace-nowrap text-slate-600">{{ $fmt($r['wcfcb']) }}</td>
                        <td class="px-2.5 py-2 text-right whitespace-nowrap text-slate-600">{{ $fmt($r['benefit_er']) }}</td>
                        <td class="px-2.5 py-2 text-right whitespace-nowrap font-bold text-navy-900 bg-sky-50">{{ $fmt($r['employer_cost']) }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot class="bg-slate-100 border-t-2 border-navy-900 font-bold text-slate-900">
                <tr>
                    <td colspan="2" class="px-2.5 py-3">TOTAL ({{ $totals['headcount'] }} employees)</td>
                    <td class="px-2.5 py-3 text-right">{{ $fmt($totals['basic']) }}</td>
                    <td class="px-2.5 py-3 text-right">{{ $fmt($totals['housing']) }}</td>
                    <td class="px-2.5 py-3 text-right">{{ $fmt($totals['transport']) }}</td>
                    <td class="px-2.5 py-3 text-right">{{ $fmt($totals['overtime']) }}</td>
                    <td class="px-2.5 py-3 text-right">{{ $fmt($totals['other_earnings']) }}</td>
                    <td class="px-2.5 py-3 text-right">{{ $fmt($totals['gross']) }}</td>
                    <td class="px-2.5 py-3 text-right text-rose-700">{{ $fmt($totals['paye']) }}</td>
                    <td class="px-2.5 py-3 text-right text-rose-700">{{ $fmt($totals['napsa_emp']) }}</td>
                    <td class="px-2.5 py-3 text-right text-rose-700">{{ $fmt($totals['nhima_emp']) }}</td>
                    <td class="px-2.5 py-3 text-right text-rose-700">{{ $fmt($totals['voluntary']) }}</td>
                    <td class="px-2.5 py-3 text-right text-emerald-800">{{ $fmt($totals['net']) }}</td>
                    <td class="px-2.5 py-3 text-right">{{ $fmt($totals['napsa_er']) }}</td>
                    <td class="px-2.5 py-3 text-right">{{ $fmt($totals['nhima_er']) }}</td>
                    <td class="px-2.5 py-3 text-right">{{ $fmt($totals['sdl']) }}</td>
                    <td class="px-2.5 py-3 text-right">{{ $fmt($totals['wcfcb']) }}</td>
                    <td class="px-2.5 py-3 text-right">{{ $fmt($totals['benefit_er']) }}</td>
                    <td class="px-2.5 py-3 text-right text-navy-900">{{ $fmt($totals['employer_cost']) }}</td>
                </tr>
            </tfoot>
        </table>
    </div>
</div>

{{-- Sign-off Block --}}
<div class="bg-white rounded-xl border border-slate-200 p-6 grid sm:grid-cols-3 gap-6 text-xs">
    <div>
        <p class="font-bold uppercase tracking-wider text-slate-400">Prepared By</p>
        <p class="mt-6 border-t border-slate-300 pt-2 text-slate-700">{{ $run->creator?->name ?? '______________________' }}</p>
    </div>
    <div>
        <p class="font-bold uppercase tracking-wider text-slate-400">Reviewed By</p>
        <p class="mt-6 border-t border-slate-300 pt-2 text-slate-700">______________________</p>
    </div>
    <div>
        <p class="font-bold uppercase tracking-wider text-slate-400">Approved By</p>
        <p class="mt-6 border-t border-slate-300 pt-2 text-slate-700">{{ $run->approver ? $run->approver->name.' ('.$run->approved_at?->format('d M Y').')' : '______________________' }}</p>
    </div>
</div>
@endsection
