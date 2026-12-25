<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Payslip {{ $employee->staff_no }} - {{ $run->period }}</title>
    <style>
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 11px; color: #1e293b; margin: 0; padding: 20px; }
        .header { border-bottom: 2px solid #0f766e; padding-bottom: 12px; margin-bottom: 16px; }
        .header table { width: 100%; }
        .company-name { font-size: 18px; font-weight: bold; color: #0f766e; margin: 0; }
        .doc-title { font-size: 16px; font-weight: bold; text-align: right; color: #0f172a; }
        .muted { color: #64748b; font-size: 10px; }
        .grid { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        .grid td, .grid th { padding: 6px 8px; border: 1px solid #e2e8f0; vertical-align: top; }
        .grid th { background: #f8fafc; text-align: left; font-weight: bold; color: #334155; }
        .num { text-align: right; font-variant-numeric: tabular-nums; }
        .net-box { background: #f0fdfa; border: 2px solid #0f766e; padding: 12px; margin: 14px 0; }
        .net-label { font-size: 12px; color: #0f766e; font-weight: bold; }
        .net-value { font-size: 20px; color: #0f766e; font-weight: bold; text-align: right; }
        .section-title { font-size: 11px; font-weight: bold; text-transform: uppercase; letter-spacing: 0.5px; color: #0f766e; margin: 12px 0 6px; }
        .footer { margin-top: 20px; padding-top: 10px; border-top: 1px solid #e2e8f0; font-size: 9px; color: #64748b; text-align: center; }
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

    <table class="grid">
        <tr>
            <th style="width: 20%;">Employee Name</th>
            <td style="width: 30%;"><strong>{{ $employee->full_name }}</strong> ({{ $employee->staff_no }})</td>
            <th style="width: 20%;">NRC / TPIN</th>
            <td style="width: 30%;">{{ $employee->nrc_number ?: '—' }} / {{ $employee->tpin ?: '—' }}</td>
        </tr>
        <tr>
            <th>Job Title / Dept</th>
            <td>{{ $employee->job_title }} {{ $employee->department ? "({$employee->department})" : '' }}</td>
            <th>NAPSA SSN / NHIMA</th>
            <td>{{ $employee->napsa_ssn ?: '—' }} / {{ $employee->nhima_number ?: '—' }}</td>
        </tr>
        <tr>
            <th>Payment Method</th>
            <td>{{ strtoupper($employee->payment_method) }} — {{ $employee->bank_name }}</td>
            <th>Account / Leave Bal</th>
            <td>{{ $employee->bank_account_no ?: '—' }} | Leave: {{ number_format($employee->annual_leave_balance, 1) }} days</td>
        </tr>
    </table>

    <table style="width: 100%; border-collapse: collapse;">
        <tr>
            <td style="width: 49%; vertical-align: top; padding-right: 6px;">
                <div class="section-title">Earnings (ZMW)</div>
                @php
                    $earningLines = $item->lines->where('category', 'earning');
                @endphp
                <table class="grid">
                    <tr><th>Description</th><th class="num">Amount</th></tr>
                    <tr><td>Basic Salary @if($item->pro_rata_factor < 1)<span class="muted">({{ number_format($item->pro_rata_factor * 100, 1) }}% pro-rata)</span>@endif</td><td class="num">{{ number_format($item->basic_salary, 2) }}</td></tr>
                    @if($item->overtime_pay > 0)<tr><td>Overtime ({{ $item->overtime_normal_hours }}h @ 1.5x, {{ $item->overtime_holiday_hours }}h @ 2x)</td><td class="num">{{ number_format($item->overtime_pay, 2) }}</td></tr>@endif
                    @if($earningLines->isNotEmpty())
                        @foreach($earningLines as $eLine)
                            @if($eLine->amount > 0)
                                <tr>
                                    <td>
                                        {{ $eLine->name }}
                                        @if(!$eLine->is_taxable)<span class="muted">(Non-Taxable)</span>@endif
                                    </td>
                                    <td class="num">{{ number_format($eLine->amount, 2) }}</td>
                                </tr>
                            @endif
                        @endforeach
                    @else
                        @if($item->housing_allowance > 0)<tr><td>Housing Allowance</td><td class="num">{{ number_format($item->housing_allowance, 2) }}</td></tr>@endif
                        @if($item->transport_allowance > 0)<tr><td>Transport Allowance</td><td class="num">{{ number_format($item->transport_allowance, 2) }}</td></tr>@endif
                        @if($item->other_taxable_allowances > 0)<tr><td>Other Taxable Allowances</td><td class="num">{{ number_format($item->other_taxable_allowances, 2) }}</td></tr>@endif
                        @if($item->bonus > 0)<tr><td>Bonus / Commission</td><td class="num">{{ number_format($item->bonus, 2) }}</td></tr>@endif
                        @if($item->non_taxable_allowances > 0)<tr><td>Non-Taxable Allowances</td><td class="num">{{ number_format($item->non_taxable_allowances, 2) }}</td></tr>@endif
                    @endif
                    <tr style="background: #f8fafc; font-weight: bold;">
                        <td>Gross Pay</td>
                        <td class="num">{{ number_format($item->gross_pay, 2) }}</td>
                    </tr>
                </table>
            </td>
            <td style="width: 49%; vertical-align: top; padding-left: 6px;">
                <div class="section-title">Deductions (ZMW)</div>
                @php
                    $deductionLines = $item->lines->where('category', 'deduction');
                @endphp
                <table class="grid">
                    <tr><th>Description</th><th class="num">Amount</th></tr>
                    <tr><td>ZRA PAYE (Income Tax)</td><td class="num">{{ number_format($item->paye, 2) }}</td></tr>
                    <tr><td>NAPSA (Employee 5%)</td><td class="num">{{ number_format($item->napsa_employee, 2) }}</td></tr>
                    <tr><td>NHIMA (Employee 1%)</td><td class="num">{{ number_format($item->nhima_employee, 2) }}</td></tr>
                    @if($deductionLines->isNotEmpty())
                        @foreach($deductionLines as $dLine)
                            @if($dLine->amount > 0)
                                <tr>
                                    <td>{{ $dLine->name }}</td>
                                    <td class="num">{{ number_format($dLine->amount, 2) }}</td>
                                </tr>
                            @endif
                        @endforeach
                    @else
                        @foreach(($item->voluntary_deductions ?? []) as $ded)
                            <tr>
                                <td>{{ $ded['name'] ?? 'Voluntary Deduction' }}</td>
                                <td class="num">{{ number_format((float) ($ded['amount'] ?? 0), 2) }}</td>
                            </tr>
                        @endforeach
                    @endif
                    <tr style="background: #f8fafc; font-weight: bold;">
                        <td>Total Deductions</td>
                        <td class="num">{{ number_format($item->total_deductions, 2) }}</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <div class="net-box">
        <table style="width: 100%;">
            <tr>
                <td class="net-label">NET PAY (ZMW)</td>
                <td class="net-value">ZMW {{ number_format($item->net_pay, 2) }}</td>
            </tr>
            @if(($item->currency ?? 'ZMW') !== 'ZMW' && (float) $item->payrollRun->exchange_rate > 0)
                <tr>
                    <td class="net-label" style="font-size: 9px; font-weight: normal;">Contract in {{ $item->currency }} · rate K {{ number_format($item->payrollRun->exchange_rate, 4) }} = 1 {{ $item->currency }}</td>
                    <td class="net-value" style="font-size: 11px;">≈ {{ $item->currency }} {{ number_format($item->net_pay / $item->payrollRun->exchange_rate, 2) }}</td>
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

    @if(! empty($verifyQr))
        <table style="width: 100%; margin-top: 14px;">
            <tr>
                <td style="width: 90px; vertical-align: top;"><img src="{{ $verifyQr }}" style="width: 80px; height: 80px;" alt="Verify"></td>
                <td style="vertical-align: middle; font-size: 9px; color: #475569;">
                    <strong style="color: #05214f;">Verify this payslip:</strong> scan the code or visit {{ $verifyUrl }}<br>
                    Verification code <strong style="font-size: 11px; color: #05214f; letter-spacing: 1px;">{{ $item->formattedVerificationCode() }}</strong>
                </td>
            </tr>
        </table>
    @endif

    <div class="footer">
        Generated in compliance with the Employment Code Act No. 3 of 2019 (Laws of Zambia). Rule Set: {{ $run->statutoryRuleVersion->name }}.
    </div>
</body>
</html>
