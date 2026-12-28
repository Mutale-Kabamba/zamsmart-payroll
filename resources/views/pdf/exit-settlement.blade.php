<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Final Settlement &amp; Certificate of Service</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; color: #0f172a; font-size: 12px; margin: 28px 34px 70px 34px; }
        h1 { font-size: 18px; margin: 0 0 4px 0; color: {{ $brand['primary'] }}; }
        .sub { color: #64748b; font-size: 11px; margin-bottom: 18px; }
        table { width: 100%; border-collapse: collapse; margin-top: 12px; }
        th, td { padding: 7px 8px; border-bottom: 1px solid #e2e8f0; text-align: left; }
        th { background: #f8fafc; font-size: 10px; text-transform: uppercase; color: #475569; }
        .num { text-align: right; }
        .total { font-weight: bold; background: #f8fafc; }
        .net { font-weight: bold; font-size: 14px; color: {{ $brand['primary'] }}; }
        .box { margin-top: 26px; padding: 14px; border: 1px solid #cbd5e1; border-radius: 6px; }
        .sig { margin-top: 34px; display: table; width: 100%; }
        .sig > div { display: table-cell; width: 50%; padding-top: 28px; font-size: 11px; color: #475569; }
        .line { border-top: 1px solid #64748b; width: 85%; margin-bottom: 4px; }
    </style>
</head>
<body>
    <h1>{{ $company->name }}</h1>
    <div class="sub">Final Settlement Statement &amp; Certificate of Service · Generated {{ now()->format('d M Y') }}</div>

    <table>
        <tr>
            <th colspan="2">Employee Information</th>
        </tr>
        <tr>
            <td><strong>Name:</strong> {{ $settlement['employee']['name'] }} ({{ $settlement['employee']['staff_no'] }})</td>
            <td><strong>NRC:</strong> {{ $settlement['employee']['nrc_number'] ?: '—' }}</td>
        </tr>
        <tr>
            <td><strong>Position:</strong> {{ $settlement['employee']['job_title'] }}</td>
            <td><strong>Department:</strong> {{ $settlement['employee']['department'] ?: '—' }}</td>
        </tr>
        <tr>
            <td><strong>Date Joined:</strong> {{ $settlement['employee']['hire_date'] }}</td>
            <td><strong>Exit Date:</strong> {{ $settlement['exit_date'] }} ({{ $settlement['reason_label'] }})</td>
        </tr>
        <tr>
            <td><strong>Service Length:</strong> {{ $settlement['months_served'] }} months ({{ $settlement['completed_years'] }} completed yr(s))</td>
            <td><strong>Basic Salary:</strong> ZMW {{ number_format($settlement['basic_salary'], 2) }}</td>
        </tr>
    </table>

    <table>
        <tr>
            <th>Settlement Item</th>
            <th class="num">Amount (ZMW)</th>
        </tr>
        <tr>
            <td>Pro-rata Final Salary ({{ $settlement['working_days_served'] }} working days)</td>
            <td class="num">{{ number_format($settlement['pro_rata_salary'], 2) }}</td>
        </tr>
        <tr>
            <td>Accrued Annual Leave Payout ({{ $settlement['leave_days'] }} days)</td>
            <td class="num">{{ number_format($settlement['leave_payout'], 2) }}</td>
        </tr>
        <tr>
            <td>Notice Pay ({{ $settlement['notice_days'] }} days)</td>
            <td class="num">{{ number_format($settlement['notice_pay'], 2) }}</td>
        </tr>
        <tr>
            <td>Fixed-Term Gratuity ({{ $settlement['gratuity_rate_pct'] }}%)</td>
            <td class="num">{{ number_format($settlement['gratuity'], 2) }}</td>
        </tr>
        <tr>
            <td>Severance Pay (Redundancy)</td>
            <td class="num">{{ number_format($settlement['severance'], 2) }}</td>
        </tr>
        <tr class="total">
            <td>Total Gross Entitlements</td>
            <td class="num">{{ number_format($settlement['total_earnings'], 2) }}</td>
        </tr>
        <tr>
            <td>Less: Outstanding Loan / Advance Balances</td>
            <td class="num">- {{ number_format($settlement['loan_balance'], 2) }}</td>
        </tr>
        <tr class="net">
            <td>Net Payable Final Settlement</td>
            <td class="num">ZMW {{ number_format($settlement['net_settlement'], 2) }}</td>
        </tr>
    </table>

    <div class="box">
        <strong>Certificate of Service</strong>
        <p style="margin:6px 0 0 0; line-height:1.5;">
            This certifies that <strong>{{ $settlement['employee']['name'] }}</strong> was employed by
            <strong>{{ $company->name }}</strong> as <strong>{{ $settlement['employee']['job_title'] }}</strong>
            from <strong>{{ $settlement['employee']['hire_date'] }}</strong> to
            <strong>{{ $settlement['exit_date'] }}</strong>. Reason for separation:
            <strong>{{ $settlement['reason_label'] }}</strong>.
        </p>
    </div>

    <div class="sig">
        <div>
            <div class="line"></div>
            Authorised Signatory — {{ $company->name }}
        </div>
        <div>
            <div class="line"></div>
            Employee Acknowledgement — {{ $settlement['employee']['name'] }}
        </div>
    </div>

    @include('pdf._brand-footer', ['company' => $company])
</body>
</html>
