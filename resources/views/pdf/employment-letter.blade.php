<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Employment Verification Letter — {{ $employee->full_name }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; color: #0f172a; font-size: 11px; line-height: 1.55; margin: 0; padding: 36px 42px 60px; }
        .header { border-bottom: 2px solid {{ $brand['primary'] ?? '#05214f' }}; padding-bottom: 14px; margin-bottom: 26px; display: table; width: 100%; }
        .header-left { display: table-cell; vertical-align: middle; width: 65%; }
        .header-right { display: table-cell; vertical-align: middle; text-align: right; width: 35%; font-size: 9.5px; color: #475569; }
        .company-name { font-size: 17px; font-weight: bold; color: {{ $brand['primary'] ?? '#05214f' }}; margin: 0; }
        .company-meta { font-size: 9.5px; color: #475569; margin: 2px 0 0; }
        .ref-row { margin-bottom: 20px; font-size: 10px; color: #475569; }
        .subject { font-size: 12.5px; font-weight: bold; text-transform: uppercase; letter-spacing: 0.4px; color: {{ $brand['primary'] ?? '#05214f' }}; margin: 20px 0 14px; }
        .details-table { width: 100%; border-collapse: collapse; margin: 16px 0 20px; }
        .details-table td { border: 1px solid #cbd5e1; padding: 7px 10px; font-size: 10.5px; }
        .details-table td.label { width: 36%; background: #f8fafc; font-weight: bold; color: #334155; }
        .signature { margin-top: 34px; }
        .sig-line { width: 210px; border-top: 1px solid #64748b; margin-bottom: 6px; }
        .note { margin-top: 26px; font-size: 9px; color: #64748b; border-top: 1px solid #e2e8f0; padding-top: 10px; }
    </style>
</head>
<body>
    <div class="header">
        <div class="header-left">
            <p class="company-name">{{ $company?->name ?? 'Employer' }}</p>
            @if ($company?->address)
                <p class="company-meta">{{ $company->address }}</p>
            @endif
            @if ($company?->tpin)
                <p class="company-meta">TPIN: {{ $company->tpin }}</p>
            @endif
        </div>
        <div class="header-right">
            <div><strong>Date:</strong> {{ $issuedAt->format('d F Y') }}</div>
            <div><strong>Ref:</strong> {{ $reference }}</div>
            @if ($company?->email)
                <div>{{ $company->email }}</div>
            @endif
            @if ($company?->phone)
                <div>{{ $company->phone }}</div>
            @endif
        </div>
    </div>

    <div class="ref-row">
        <strong>To:</strong> {{ $addressedTo }}<br>
        @if ($purpose)
            <strong>Purpose:</strong> {{ $purpose }}
        @endif
    </div>

    <div class="subject">Confirmation of Employment &amp; Remuneration</div>

    <p>Dear Sir/Madam,</p>

    <p>
        This letter serves to formally confirm that <strong>{{ $employee->full_name }}</strong>
        @if ($employee->nrc_number) (NRC No.: <strong>{{ $employee->nrc_number }}</strong>) @endif
        is currently employed by <strong>{{ $company?->name ?? 'our organisation' }}</strong>
        as a <strong>{{ $employee->job_title ?: 'Staff Member' }}</strong>
        @if ($employee->department) in the <strong>{{ $employee->department }}</strong> department @endif
        on a <strong>{{ ucfirst(str_replace('_', ' ', $contract?->contract_type ?? 'permanent')) }}</strong> basis.
    </p>

    <table class="details-table">
        <tr>
            <td class="label">Employee Name</td>
            <td>{{ $employee->full_name }}</td>
        </tr>
        <tr>
            <td class="label">Staff Number</td>
            <td>{{ $employee->staff_no ?: '—' }}</td>
        </tr>
        <tr>
            <td class="label">NRC Number</td>
            <td>{{ $employee->nrc_number ?: '—' }}</td>
        </tr>
        <tr>
            <td class="label">Job Title</td>
            <td>{{ $employee->job_title ?: '—' }}</td>
        </tr>
        <tr>
            <td class="label">Date of Employment</td>
            <td>{{ $employee->hire_date ? \Carbon\Carbon::parse($employee->hire_date)->format('d F Y') : '—' }}</td>
        </tr>
        <tr>
            <td class="label">Employment Status</td>
            <td>{{ ucfirst($employee->status ?? 'active') }}</td>
        </tr>
        <tr>
            <td class="label">Monthly Basic Salary</td>
            <td><strong>ZMW {{ number_format($basicSalary, 2) }}</strong></td>
        </tr>
        @if ($monthlyGross > $basicSalary)
            <tr>
                <td class="label">Total Monthly Gross (incl. fixed allowances)</td>
                <td><strong>ZMW {{ number_format($monthlyGross, 2) }}</strong></td>
            </tr>
        @endif
    </table>

    <p>
        This letter has been issued at the request of the employee for {{ $purpose ? strtolower($purpose) : 'official verification' }} purposes,
        and without any financial liability or guarantee on the part of {{ $company?->name ?? 'the employer' }}.
    </p>

    <p>Should you require any further confirmation, please contact our Human Resources department quoting reference <strong>{{ $reference }}</strong>.</p>

    <div class="signature">
        <div class="sig-line"></div>
        <strong>Human Resources Department</strong><br>
        {{ $company?->name ?? '' }}
    </div>

    <div class="note">
        System-generated official confirmation issued via {{ config('app.name', 'ZamSmart Payroll') }} on {{ $issuedAt->format('d M Y H:i') }} · Verification Ref: {{ $reference }}.
    </div>

    @include('pdf._brand-footer', ['company' => $company, 'brand' => $brand])
</body>
</html>
