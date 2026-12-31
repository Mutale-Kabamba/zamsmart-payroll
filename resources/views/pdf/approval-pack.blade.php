<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Approval Pack — {{ $run->period }}</title>
    <style>
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 9px; color: #0f172a; margin: 16px; }
        .head { border-bottom: 3px solid #05214f; padding-bottom: 8px; margin-bottom: 12px; }
        h1 { margin: 0; font-size: 16px; color: #05214f; }
        h2 { margin: 14px 0 6px; font-size: 11px; color: #05214f; border-bottom: 1px solid #cbd5e1; padding-bottom: 3px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        th { background: #05214f; color: #fff; text-align: left; padding: 4px 6px; font-size: 8px; }
        td { border: 1px solid #cbd5e1; padding: 4px 6px; }
        .right { text-align: right; }
        .tot { background: #f1f5f9; font-weight: bold; }
        .page-break { page-break-before: always; }
    </style>
</head>
<body>
    <div class="head">
        <h1>{{ $company?->name }} — Payroll Approval Pack ({{ $run->period }})</h1>
        <div>Status: <strong>{{ strtoupper($run->status) }}</strong> &bull; Pay Date: {{ $run->pay_date?->format('d M Y') }} &bull; Employees: {{ $run->items->count() }} &bull; Generated: {{ now()->format('d M Y H:i') }}</div>
    </div>

    <h2>1. Payroll Register</h2>
    <table>
        <thead>
            <tr>
                <th>Staff No</th><th>Employee</th><th class="right">Basic (ZMW)</th><th class="right">Gross (ZMW)</th>
                <th class="right">PAYE</th><th class="right">NAPSA</th><th class="right">NHIMA</th><th class="right">Net Pay (ZMW)</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($run->items as $item)
                <tr>
                    <td>{{ $item->employee?->staff_no }}</td>
                    <td>{{ $item->employee?->full_name }}</td>
                    <td class="right">{{ number_format($item->basic_salary, 2) }}</td>
                    <td class="right">{{ number_format($item->gross_pay, 2) }}</td>
                    <td class="right">{{ number_format($item->paye, 2) }}</td>
                    <td class="right">{{ number_format($item->napsa_employee, 2) }}</td>
                    <td class="right">{{ number_format($item->nhima_employee, 2) }}</td>
                    <td class="right"><strong>{{ number_format($item->net_pay, 2) }}</strong></td>
                </tr>
            @endforeach
            <tr class="tot">
                <td colspan="2">TOTAL</td>
                <td class="right">{{ number_format($run->items->sum('basic_salary'), 2) }}</td>
                <td class="right">{{ number_format($run->items->sum('gross_pay'), 2) }}</td>
                <td class="right">{{ number_format($run->items->sum('paye'), 2) }}</td>
                <td class="right">{{ number_format($run->items->sum('napsa_employee'), 2) }}</td>
                <td class="right">{{ number_format($run->items->sum('nhima_employee'), 2) }}</td>
                <td class="right">{{ number_format($run->items->sum('net_pay'), 2) }}</td>
            </tr>
        </tbody>
    </table>

    <h2>2. Balanced Payroll Journal ({{ $payrollJournal['balanced'] ? 'BALANCED' : 'CHECK' }})</h2>
    <table>
        <thead>
            <tr><th>Account</th><th>Account Name</th><th class="right">Debit (ZMW)</th><th class="right">Credit (ZMW)</th><th>Reference</th></tr>
        </thead>
        <tbody>
            @foreach ($payrollJournal['lines'] as $l)
                <tr>
                    <td>{{ $l['account'] }}</td><td>{{ $l['account_name'] }}</td>
                    <td class="right">{{ $l['debit'] > 0 ? number_format($l['debit'], 2) : '' }}</td>
                    <td class="right">{{ $l['credit'] > 0 ? number_format($l['credit'], 2) : '' }}</td>
                    <td>{{ $l['reference'] }}</td>
                </tr>
            @endforeach
            <tr class="tot">
                <td colspan="2">TOTAL</td>
                <td class="right">{{ number_format($payrollJournal['total_debits'], 2) }}</td>
                <td class="right">{{ number_format($payrollJournal['total_credits'], 2) }}</td>
                <td>Net Pay Check: K {{ number_format($payrollJournal['net_pay_check'], 2) }}</td>
            </tr>
        </tbody>
    </table>

    <h2>3. Month-End Gratuity &amp; Leave Liabilities ({{ $liabilities['provisional'] ? 'Provisional' : 'Final' }})</h2>
    <table>
        <thead>
            <tr>
                <th>Staff No</th><th>Employee</th><th class="right">Grat. Opening</th><th class="right">Grat. Accrued</th>
                <th class="right">Grat. Closing</th><th class="right">Leave Days</th><th class="right">Leave Prov. (ZMW)</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($liabilities['rows'] as $row)
                <tr>
                    <td>{{ $row['staff_no'] }}</td><td>{{ $row['employee_name'] }}</td>
                    <td class="right">{{ number_format($row['gratuity_opening'], 2) }}</td>
                    <td class="right">{{ number_format($row['gratuity_accrued'], 2) }}</td>
                    <td class="right">{{ number_format($row['gratuity_closing'], 2) }}</td>
                    <td class="right">{{ number_format($row['leave_closing_days'], 2) }}</td>
                    <td class="right">{{ number_format($row['leave_closing_zmw'], 2) }}</td>
                </tr>
            @endforeach
            <tr class="tot">
                <td colspan="2">TOTAL</td>
                <td class="right">{{ number_format($liabilities['totals']['gratuity_opening'], 2) }}</td>
                <td class="right">{{ number_format($liabilities['totals']['gratuity_accrued'], 2) }}</td>
                <td class="right">{{ number_format($liabilities['totals']['gratuity_closing'], 2) }}</td>
                <td class="right">{{ number_format($liabilities['totals']['leave_closing_days'], 2) }}</td>
                <td class="right">{{ number_format($liabilities['totals']['leave_closing_zmw'], 2) }}</td>
            </tr>
        </tbody>
    </table>

    @if ($run->anomalyFlags->isNotEmpty())
        <h2>4. Run Exceptions &amp; Anomaly Flags</h2>
        <table>
            <thead><tr><th>Severity</th><th>Title</th><th>Detail</th></tr></thead>
            <tbody>
                @foreach ($run->anomalyFlags as $flag)
                    <tr><td>{{ strtoupper($flag->severity) }}</td><td>{{ $flag->title }}</td><td>{{ $flag->message }}</td></tr>
                @endforeach
            </tbody>
        </table>
    @endif
</body>
</html>
