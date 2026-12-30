<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>WHT Certificate — {{ $ref }}</title>
    <style>
        body { font-family: DejaVu Sans, Arial, sans-serif; color: #0f172a; font-size: 12px; margin: 28px; }
        .header { border-bottom: 3px solid #05214f; padding-bottom: 12px; margin-bottom: 20px; }
        .brand { color: #05214f; font-size: 20px; font-weight: bold; }
        .sub { color: #475569; font-size: 11px; margin-top: 2px; }
        .title { text-align: center; background: #f1f5f9; border: 1px solid #cbd5e1; padding: 10px; margin: 16px 0; }
        .title h1 { margin: 0; font-size: 15px; color: #05214f; letter-spacing: 0.5px; }
        .title p { margin: 3px 0 0; font-size: 10px; color: #475569; }
        table.meta { width: 100%; border-collapse: collapse; margin-bottom: 18px; }
        table.meta td { width: 50%; vertical-align: top; padding: 8px 10px; border: 1px solid #cbd5e1; }
        .label { font-size: 9px; text-transform: uppercase; color: #64748b; letter-spacing: 0.4px; margin-bottom: 4px; font-weight: bold; }
        table.amounts { width: 100%; border-collapse: collapse; margin: 16px 0; }
        table.amounts th { background: #05214f; color: #fff; padding: 8px 10px; font-size: 10px; text-align: left; }
        table.amounts td { padding: 8px 10px; border: 1px solid #cbd5e1; }
        .right { text-align: right; }
        .total { background: #f8fafc; font-weight: bold; }
        .footer { margin-top: 28px; font-size: 10px; color: #475569; border-top: 1px solid #cbd5e1; padding-top: 10px; }
    </style>
</head>
<body>
    <div class="header">
        <div class="brand">{{ $company->name }}</div>
        <div class="sub">
            @if ($company->tpin) TPIN: {{ $company->tpin }} @endif
            @if ($company->address) &bull; {{ $company->address }} @endif
            @if ($company->email) &bull; {{ $company->email }} @endif
        </div>
    </div>

    <div class="title">
        <h1>CERTIFICATE OF WITHHOLDING TAX (WHT) DEDUCTED</h1>
        <p>Issued under the Zambia Income Tax Act &bull; Reference: <strong>{{ $ref }}</strong> &bull; Tax Period: <strong>{{ $payment->period }}</strong></p>
    </div>

    <table class="meta">
        <tr>
            <td>
                <div class="label">Withholding Agent (Payer)</div>
                <strong>{{ $company->name }}</strong><br>
                TPIN: {{ $company->tpin ?: '—' }}<br>
                PACRA: {{ $company->pacra_number ?: '—' }}<br>
                Email: {{ $company->email ?: '—' }}
            </td>
            <td>
                <div class="label">Payee (Consultant / Contractor)</div>
                <strong>{{ $contractor->name }}</strong><br>
                TPIN: {{ $contractor->tpin ?: 'Not provided' }}<br>
                Residency: {{ $contractor->is_resident ? 'Resident' : 'Non-Resident' }}<br>
                Engagement: {{ \App\Models\Contractor::ENGAGEMENT_TYPES[$contractor->engagement_type ?? 'individual_consultant'] ?? 'Consultant' }}
            </td>
        </tr>
    </table>

    <table class="amounts">
        <thead>
            <tr>
                <th>Invoice / Ref</th>
                <th>Payment Date</th>
                <th>Nature of Service</th>
                <th class="right">Gross (ZMW)</th>
                <th class="right">WHT Rate</th>
                <th class="right">WHT Deducted (ZMW)</th>
                <th class="right">Net Paid (ZMW)</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>{{ $payment->invoice_no ?: '—' }}</td>
                <td>{{ $payment->payment_date->format('d M Y') }}</td>
                <td>{{ $payment->description ?: ($contractor->service ?: 'Consultancy services') }}</td>
                <td class="right">{{ number_format($payment->gross, 2) }}</td>
                <td class="right">{{ number_format($payment->wht_rate * 100, 1) }}%</td>
                <td class="right">{{ number_format($payment->wht_amount, 2) }}</td>
                <td class="right">{{ number_format($payment->net, 2) }}</td>
            </tr>
            <tr class="total">
                <td colspan="3">TOTAL</td>
                <td class="right">{{ number_format($payment->gross, 2) }}</td>
                <td class="right">—</td>
                <td class="right">{{ number_format($payment->wht_amount, 2) }}</td>
                <td class="right">{{ number_format($payment->net, 2) }}</td>
            </tr>
        </tbody>
    </table>

    <p style="font-size: 11px; color: #334155;">
        We certify that Withholding Tax of <strong>ZMW {{ number_format($payment->wht_amount, 2) }}</strong> has been deducted from the gross payment above and is due to be remitted to the <strong>Zambia Revenue Authority (ZRA)</strong> by the 14th day of the following month.
    </p>

    <div class="footer">
        Generated via ZamSmart Payroll on {{ now()->format('d M Y H:i') }} &bull; Status: {{ ucfirst($payment->status) }}
        @if ($payment->approver) &bull; Approved by {{ $payment->approver->name }} @endif
    </div>
</body>
</html>
