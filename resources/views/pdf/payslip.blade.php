<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Payslip {{ $employee->staff_no }} - {{ $run->period }}</title>
    <style>
        @page { size: A5 landscape; margin: 7mm 9mm 10mm; }
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 7px; line-height: 1.2; color: #1e293b; margin: 0; padding: 0; }
        .header { border-bottom: 1.5px solid #4aa8ff; padding-bottom: 5px; margin-bottom: 6px; }
        .header table { width: 100%; }
        .company-name { font-size: 13px; font-weight: bold; color: #05214f; margin: 0; }
        .doc-title { font-size: 11.5px; font-weight: bold; text-align: right; color: #0f172a; }
        .muted { color: #64748b; font-size: 7px; }
        .grid { width: 100%; border-collapse: collapse; margin-bottom: 5px; }
        .grid td, .grid th { padding: 2px 5px; border: 1px solid #e2e8f0; vertical-align: top; }
        .grid th { background: #f8fafc; text-align: left; font-weight: bold; color: #334155; }
        .num { text-align: right; font-variant-numeric: tabular-nums; }
        .net-box { background: #eff7ff; border: 1.5px solid #05214f; padding: 3px 8px; margin: 5px 0 3px; }
        .net-label { font-size: 8.5px; color: #05214f; font-weight: bold; }
        .net-box td { padding: 0; }
        .net-value { font-size: 11.5px; color: #05214f; font-weight: bold; text-align: right; }
        .section-title { font-size: 7px; font-weight: bold; text-transform: uppercase; letter-spacing: 0.4px; color: #05214f; margin: 5px 0 2px; }
        .details { width: 100%; border-collapse: collapse; margin-bottom: 5px; }
        .details td { padding: 0.5px 3px; vertical-align: top; }
        .d-label { width: 11%; color: #64748b; }
        .d-colon { width: 1%; color: #94a3b8; }
        .d-value { width: 21%; color: #0f172a; font-weight: bold; }
        .pay { width: 100%; border-collapse: collapse; border: 1px solid #cbd5e1; }
        .pay th { background: #f8fafc; color: #334155; text-align: left; padding: 2.5px 5px; border-bottom: 1px solid #cbd5e1; }
        .pay td { padding: 1px 5px; }
        .pay th.num { text-align: right; }
        .pay .split { border-left: 1px solid #cbd5e1; }
        .pay .total td { font-weight: bold; background: #f8fafc; border-top: 1px solid #cbd5e1; padding: 2.5px 5px; }
        .footer { position: fixed; left: 0; right: 0; bottom: -6mm; padding-top: 3px; border-top: 1px solid #e2e8f0; font-size: 6px; color: #64748b; text-align: center; }
    </style>
</head>
<body>
    <div class="header">
        <table>
            <tr>
                <td>
                    <p class="company-name">{{ $company->name }}</p>
                    <div class="muted">{{ $company->address }}</div>
                    <div class="muted">TPIN: {{ $company->tpin }} | NAPSA: {{ $company->napsa_employer_no }} | NHIMA: {{ $company->nhima_employer_no }}</div>
                </td>
                <td style="text-align: right;">
                    <div class="doc-title">PAYSLIP</div>
                    <div class="muted">Period: <strong>{{ $run->period }}</strong></div>
                    <div class="muted">Pay Date: {{ $run->pay_date->format('d M Y') }}</div>
                    <div class="muted">Status: {{ strtoupper($run->status) }}</div>
                </td>
            </tr>
        </table>
    </div>

    @php
        $earnings = [];
        $earnings[] = ['Basic Salary'.($item->pro_rata_factor < 1 ? ' ('.number_format($item->pro_rata_factor * 100, 1).'% pro-rata)' : ''), $item->basic_salary];
        if ($item->overtime_pay > 0) {
            $earnings[] = ["Overtime ({$item->overtime_normal_hours}h @ 1.5x, {$item->overtime_holiday_hours}h @ 2x)", $item->overtime_pay];
        }
        $earningLines = $item->lines->where('category', 'earning');
        if ($earningLines->isNotEmpty()) {
            foreach ($earningLines as $line) {
                if ($line->amount > 0) {
                    $earnings[] = [$line->name.($line->is_taxable ? '' : ' (Non-Taxable)'), $line->amount];
                }
            }
        } else {
            foreach ([
                'Housing Allowance' => $item->housing_allowance,
                'Transport Allowance' => $item->transport_allowance,
                'Other Taxable Allowances' => $item->other_taxable_allowances,
                'Bonus / Commission' => $item->bonus,
                'Non-Taxable Allowances' => $item->non_taxable_allowances,
            ] as $label => $amount) {
                if ($amount > 0) {
                    $earnings[] = [$label, $amount];
                }
            }
        }

        $deductions = [
            ['ZRA PAYE (Income Tax)', $item->paye],
            ['NAPSA (Employee 5%)', $item->napsa_employee],
            ['NHIMA (Employee 1%)', $item->nhima_employee],
        ];
        $deductionLines = $item->lines->where('category', 'deduction');
        if ($deductionLines->isNotEmpty()) {
            foreach ($deductionLines as $line) {
                if ($line->amount > 0) {
                    $deductions[] = [$line->name, $line->amount];
                }
            }
        } else {
            foreach (($item->voluntary_deductions ?? []) as $ded) {
                $deductions[] = [$ded['name'] ?? 'Voluntary Deduction', (float) ($ded['amount'] ?? 0)];
            }
        }
        $rows = max(count($earnings), count($deductions));

        $daysWorked = (float) $item->working_days_in_month > 0
            ? number_format(max(0, (float) $item->working_days_in_month - (float) $item->unpaid_leave_days), 1)
            : null;
        $details = [
            [['Employee ID', $employee->staff_no], ['Name', $employee->full_name], ['NRC', $employee->nrc_number]],
            [['Department', $employee->department], ['Designation', $employee->job_title], ['TPIN', $employee->tpin]],
            [['Date of Joining', $employee->hire_date?->format('d M Y')], ['Days Worked', $daysWorked], ['NAPSA SSN', $employee->napsa_ssn]],
            [['Payment Method', strtoupper((string) $employee->payment_method)], ['Bank Name', $employee->bank_name], ['NHIMA No.', $employee->nhima_number]],
            [['Account No.', $employee->bank_account_no], ['Leave Balance', number_format((float) $employee->annual_leave_balance, 1).' days'], ['Currency', $item->currency ?? 'ZMW']],
        ];
    @endphp

    <table class="details">
        @foreach($details as $row)
            <tr>
                @foreach($row as [$label, $value])
                    <td class="d-label">{{ $label }}</td>
                    <td class="d-colon">:</td>
                    <td class="d-value">{{ filled($value) ? $value : '—' }}</td>
                @endforeach
            </tr>
        @endforeach
    </table>

    <table class="pay">
        <thead>
            <tr>
                <th style="width: 34%;">Earnings</th>
                <th class="num" style="width: 15%;">Amount (ZMW)</th>
                <th class="split" style="width: 36%;">Deductions</th>
                <th class="num" style="width: 15%;">Amount (ZMW)</th>
            </tr>
        </thead>
        <tbody>
            @for($i = 0; $i < $rows; $i++)
                <tr>
                    <td>{{ $earnings[$i][0] ?? '' }}</td>
                    <td class="num">{{ isset($earnings[$i]) ? number_format($earnings[$i][1], 2) : '' }}</td>
                    <td class="split">{{ $deductions[$i][0] ?? '' }}</td>
                    <td class="num">{{ isset($deductions[$i]) ? number_format($deductions[$i][1], 2) : '' }}</td>
                </tr>
            @endfor
            <tr class="total">
                <td>Gross Pay</td>
                <td class="num">{{ number_format($item->gross_pay, 2) }}</td>
                <td class="split">Total Deductions</td>
                <td class="num">{{ number_format($item->total_deductions, 2) }}</td>
            </tr>
        </tbody>
    </table>

    <div class="net-box">
        <table style="width: 100%;">
            <tr>
                <td class="net-label">NET PAY (ZMW)</td>
                <td class="net-value">ZMW {{ number_format($item->net_pay, 2) }}</td>
            </tr>
            @if(($item->currency ?? 'ZMW') !== 'ZMW' && (float) $item->payrollRun->exchange_rate > 0)
                <tr>
                    <td class="net-label" style="font-size: 6.5px; font-weight: normal;">Contract in {{ $item->currency }} · rate K {{ number_format($item->payrollRun->exchange_rate, 4) }} = 1 {{ $item->currency }}</td>
                    <td class="net-value" style="font-size: 8px;">≈ {{ $item->currency }} {{ number_format($item->net_pay / $item->payrollRun->exchange_rate, 2) }}</td>
                </tr>
            @endif
        </table>
    </div>

    <div class="section-title">Employer Contributions & Year-to-Date (YTD) Summary</div>
    <table class="grid">
        <tr>
            <th>Employer NAPSA (5%)</th>
            <th>Employer NHIMA (1%)</th>
            <th>Gratuity Accrual</th>
            <th>YTD Gross</th>
            <th>YTD PAYE</th>
            <th>YTD Net Pay</th>
        </tr>
        <tr>
            <td class="num">{{ number_format($item->napsa_employer, 2) }}</td>
            <td class="num">{{ number_format($item->nhima_employer, 2) }}</td>
            <td class="num">{{ number_format($item->gratuity_accrual, 2) }}</td>
            <td class="num">{{ number_format($ytd['gross_pay'], 2) }}</td>
            <td class="num">{{ number_format($ytd['paye'], 2) }}</td>
            <td class="num"><strong>{{ number_format($ytd['net_pay'], 2) }}</strong></td>
        </tr>
    </table>

    <table style="width: 100%; border-collapse: collapse;">
        <tr>
            <td style="vertical-align: top; padding: 0;{{ empty($loanBalances) ? ' width: 0;' : '' }}">
            @if(! empty($loanBalances))
                <div class="section-title">Loans &amp; Advances</div>
                <table class="grid">
                    <tr><th>Facility</th><th>Deducted this month</th><th>Balance remaining</th></tr>
                    @foreach($loanBalances as $row)
                        <tr>
                            <td>{{ $row['label'] }}</td>
                            <td class="num">{{ number_format($row['deducted'], 2) }}</td>
                            <td class="num"><strong>{{ number_format($row['balance'], 2) }}</strong></td>
                        </tr>
                    @endforeach
                </table>
            @endif
            </td>
            <td style="vertical-align: bottom; padding: 0 0 0 10px;{{ empty($loanBalances) ? '' : ' width: 42%;' }}">
            @if(! empty($verifyQr))
                <table style="width: 100%; margin-top: 4px;">
                    <tr>
                        <td style="width: 50px; vertical-align: top;"><img src="{{ $verifyQr }}" style="width: 44px; height: 44px;" alt="Verify"></td>
                        <td style="vertical-align: middle; font-size: 6.5px; color: #475569;">
                            <strong style="color: #05214f;">Verify this payslip:</strong> scan the code or visit {{ $verifyUrl }}<br>
                            Verification code <strong style="font-size: 8px; color: #05214f; letter-spacing: 1px;">{{ $item->formattedVerificationCode() }}</strong>
                        </td>
                    </tr>
                </table>
            @endif
            </td>
        </tr>
    </table>

    <div class="footer">
        Generated in compliance with the Employment Code Act No. 3 of 2019 (Laws of Zambia). Rule Set: {{ $run->statutoryRuleVersion->name }}.
    </div>
    @include('pdf._brand-footer', ['company' => $company ?? null])
</body>
</html>
