@extends('layouts.app')
@section('title', 'My Payslips — ZamSmart Payroll')

@section('content')
<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-slate-900">My Payslip Vault</h1>
        <p class="text-sm text-slate-500">Download your approved monthly payslips and annual ZRA P9 tax summary.</p>
    </div>
    <div class="flex sm:justify-end">
        <a href="{{ route('portal.p9', $ytd['year']) }}" class="px-4 py-2 rounded-lg bg-teal-600 hover:bg-teal-700 text-white text-sm font-semibold">
            ↓ Download {{ $ytd['year'] }} P9 Tax Summary
        </a>
    </div>
</div>

<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6 text-center sm:text-left">
    <div class="bg-white rounded-xl border border-slate-200 p-4">
        <div class="text-xs font-semibold uppercase text-slate-500"><x-ui.term term="gross">{{ $ytd['year'] }} YTD Gross</x-ui.term></div>
        <div class="text-xl font-bold text-slate-900 tabular-nums mt-1">K {{ number_format($ytd['gross_pay'], 2) }}</div>
    </div>
    <div class="bg-white rounded-xl border border-slate-200 p-4">
        <div class="text-xs font-semibold uppercase text-slate-500"><x-ui.term term="paye" align="right">{{ $ytd['year'] }} YTD PAYE Paid</x-ui.term></div>
        <div class="text-xl font-bold text-rose-700 tabular-nums mt-1">K {{ number_format($ytd['paye'], 2) }}</div>
    </div>
    <div class="bg-white rounded-xl border border-slate-200 p-4">
        <div class="text-xs font-semibold uppercase text-slate-500"><x-ui.term term="napsa">{{ $ytd['year'] }} YTD NAPSA</x-ui.term></div>
        <div class="text-xl font-bold text-slate-900 tabular-nums mt-1">K {{ number_format($ytd['napsa_employee'], 2) }}</div>
    </div>
    <div class="bg-teal-50 rounded-xl border border-teal-200 p-4">
        <div class="text-xs font-semibold uppercase text-teal-700"><x-ui.term term="net" align="right">{{ $ytd['year'] }} YTD Net Pay</x-ui.term></div>
        <div class="text-xl font-bold text-teal-800 tabular-nums mt-1">K {{ number_format($ytd['net_pay'], 2) }}</div>
    </div>
</div>

<div class="bg-white rounded-xl border border-slate-200 p-6">
    <p x-data="{ offline: ! navigator.onLine }" @online.window="offline = false" @offline.window="offline = true" x-show="offline" x-cloak
       class="mb-4 rounded-lg bg-amber-50 border border-amber-200 px-3 py-2 text-xs text-amber-800">You're offline. Payslips you opened recently, and your latest three, still open.</p>

    @if($payslips->isEmpty())
        <x-ui.empty-state icon="document" title="No payslips yet">
            Your payslips appear here as soon as your employer approves a payroll that includes you. You'll be able to open them even without signal.
        </x-ui.empty-state>
    @else
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="text-xs uppercase text-slate-500 border-b border-slate-200">
                    <tr>
                        <th class="py-2.5">Period</th>
                        <th class="py-2.5 text-right">Gross</th>
                        <th class="py-2.5 text-right">PAYE</th>
                        <th class="py-2.5 text-right">Deductions</th>
                        <th class="py-2.5 text-right">Net Pay</th>
                        <th class="py-2.5 text-right">Download</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($payslips as $slip)
                        <tr>
                            <td class="py-3 font-semibold">{{ $slip->payrollRun->period }}</td>
                            <td class="py-3 text-right tabular-nums">K {{ number_format($slip->gross_pay, 2) }}</td>
                            <td class="py-3 text-right tabular-nums text-rose-700">K {{ number_format($slip->paye, 2) }}</td>
                            <td class="py-3 text-right tabular-nums">K {{ number_format($slip->total_deductions, 2) }}</td>
                            <td class="py-3 text-right font-bold text-teal-700 tabular-nums">K {{ number_format($slip->net_pay, 2) }}</td>
                            <td class="py-3 text-right">
                                <a href="{{ route('payslips.download', $slip) }}" class="px-3 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-xs font-semibold text-slate-800">Download PDF</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>

<script>
    // Keep the latest payslips on the phone so they open without signal.
    if ('serviceWorker' in navigator && navigator.onLine) {
        navigator.serviceWorker.ready.then((reg) => reg.active && reg.active.postMessage({
            type: 'cache-payslips',
            urls: @js($payslips->take(3)->map(fn ($slip) => route('payslips.download', $slip))->values()),
        }));
    }
</script>
@endsection
