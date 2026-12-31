@extends('layouts.app')
@section('title', 'Accounting & Journals — ZamSmart Payroll')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">Accounting Journals &amp; COA Mapping</h1>
            <p class="text-sm text-slate-500">Export strictly balanced double-entry Payroll &amp; Bank Payment journals directly to Sage Pastel, Palladium, QuickBooks, or Xero.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('accounting.missing-details') }}" class="rounded-lg border border-amber-300 bg-amber-50 px-3.5 py-2 text-sm font-semibold text-amber-800 hover:bg-amber-100">Missing Details Check</a>
            @if ($latestRun)
                <a href="{{ route('reports.pivot', $latestRun) }}" class="rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">Cost Pivot</a>
            @endif
            <a href="{{ route('reports.builder') }}" class="rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">Custom Report Builder &rarr;</a>
        </div>
    </div>

    @if ($latestRun)
        <div class="rounded-xl border border-slate-200 bg-white p-5 space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <h2 class="text-base font-bold text-slate-900">Exports for Latest Run: {{ $latestRun->period }} ({{ ucfirst($latestRun->status) }})</h2>
                    <p class="text-xs text-slate-500">Balanced: {{ $payrollJournal['balanced'] ? 'Yes' : 'Check rounding' }} &bull; Net Pay Check: K {{ number_format($payrollJournal['net_pay_check'], 2) }}</p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('accounting.journal.export', [$latestRun, 'payroll']) }}" class="rounded-lg bg-teal-600 hover:bg-teal-700 text-white px-3 py-1.5 text-xs font-semibold">Payroll Journal CSV</a>
                    <a href="{{ route('accounting.journal.export', [$latestRun, 'bank']) }}" class="rounded-lg bg-slate-800 hover:bg-slate-900 text-white px-3 py-1.5 text-xs font-semibold">Bank Journal CSV</a>
                    <a href="{{ route('accounting.approval-pack', $latestRun) }}" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">Approval Pack PDF</a>
                    <a href="{{ route('accounting.liabilities', $latestRun) }}" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">Liability Schedules</a>
                    <a href="{{ route('accounting.remittance', $latestRun) }}" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">Remittance CSV</a>
                    <a href="{{ route('accounting.payslips-zip', $latestRun) }}" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">All Payslips ZIP</a>
                </div>
            </div>

            <div class="overflow-x-auto border-t border-slate-100 pt-3">
                <div class="text-xs font-semibold text-slate-500 mb-2">Portal-Exact Statutory CSVs (with heading-row toggle):</div>
                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('accounting.portal-return', [$latestRun, 'napsa-portal', 'headers' => 0]) }}" class="rounded border border-slate-300 px-2.5 py-1 text-xs hover:bg-slate-50">NAPSA Portal (no header)</a>
                    <a href="{{ route('accounting.portal-return', [$latestRun, 'nhima-portal', 'headers' => 0]) }}" class="rounded border border-slate-300 px-2.5 py-1 text-xs hover:bg-slate-50">NHIMA Portal (no header)</a>
                    <a href="{{ route('accounting.portal-return', [$latestRun, 'zra-paye-portal', 'headers' => 1]) }}" class="rounded border border-slate-300 px-2.5 py-1 text-xs hover:bg-slate-50">ZRA PAYE Portal (camelCase)</a>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="border-b border-slate-100 text-left text-xs uppercase text-slate-400">
                        <tr>
                            <th class="px-3 py-2">Account</th>
                            <th class="px-3 py-2">Name</th>
                            <th class="px-3 py-2 text-right">Debit (ZMW)</th>
                            <th class="px-3 py-2 text-right">Credit (ZMW)</th>
                            <th class="px-3 py-2">Reference</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($payrollJournal['lines'] as $line)
                            <tr>
                                <td class="px-3 py-2 font-mono text-xs">{{ $line['account'] }}</td>
                                <td class="px-3 py-2">{{ $line['account_name'] }}</td>
                                <td class="px-3 py-2 text-right">{{ $line['debit'] > 0 ? number_format($line['debit'], 2) : '' }}</td>
                                <td class="px-3 py-2 text-right">{{ $line['credit'] > 0 ? number_format($line['credit'], 2) : '' }}</td>
                                <td class="px-3 py-2 text-xs text-slate-500">{{ $line['reference'] }}</td>
                            </tr>
                        @endforeach
                        <tr class="font-bold bg-slate-50">
                            <td colspan="2" class="px-3 py-2">TOTAL</td>
                            <td class="px-3 py-2 text-right">{{ number_format($payrollJournal['total_debits'], 2) }}</td>
                            <td class="px-3 py-2 text-right">{{ number_format($payrollJournal['total_credits'], 2) }}</td>
                            <td class="px-3 py-2 text-xs text-emerald-700">{{ $payrollJournal['balanced'] ? 'Balanced' : 'Out of balance' }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <div class="rounded-xl border border-slate-200 bg-white p-5">
        <h2 class="text-base font-bold text-slate-900 mb-3">Chart of Accounts Mapping</h2>
        <form method="POST" action="{{ route('accounting.accounts.update') }}" class="space-y-4">
            @csrf
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3">
                @foreach ($map as $key => $acct)
                    <div class="rounded-lg border border-slate-200 p-3 bg-slate-50/50 space-y-1.5">
                        <div class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">{{ str_replace('_', ' ', $key) }}</div>
                        <div class="grid grid-cols-3 gap-2">
                            <input name="accounts[{{ $key }}][code]" value="{{ $acct['code'] }}" class="rounded border border-slate-300 bg-white px-2 py-1 text-xs font-mono" required>
                            <input name="accounts[{{ $key }}][name]" value="{{ $acct['name'] }}" class="col-span-2 rounded border border-slate-300 bg-white px-2 py-1 text-xs" required>
                        </div>
                    </div>
                @endforeach
            </div>
            <button type="submit" class="rounded-lg bg-teal-600 hover:bg-teal-700 text-white px-4 py-2 text-sm font-semibold">Save Account Mapping</button>
        </form>
    </div>
</div>
@endsection
