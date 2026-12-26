@php
    $v = fn ($path, $default = '—') => data_get($p, $path) !== null && data_get($p, $path) !== '' ? data_get($p, $path) : $default;
    $money = fn ($path) => (data_get($p, 'pay.currency', 'ZMW') === 'USD' ? 'USD ' : 'K ').number_format((float) data_get($p, $path, 0), 2);
    $date = fn ($path) => data_get($p, $path) ? \Carbon\Carbon::parse(data_get($p, $path))->format('j F Y') : '—';
    $type = data_get($p, 'term.contract_type');
@endphp
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <style>
        @page { margin: 28px 36px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 10.5px; color: #1e293b; line-height: 1.5; }
        h1 { font-size: 17px; color: #05214f; margin: 0 0 2px 0; }
        .sub { color: #64748b; font-size: 10px; margin-bottom: 14px; }
        h2 { font-size: 11.5px; color: #05214f; border-bottom: 1px solid #cbd5e1; padding-bottom: 2px; margin: 14px 0 6px 0; }
        table.kv { width: 100%; border-collapse: collapse; }
        table.kv td { padding: 2px 4px; vertical-align: top; }
        table.kv td.k { width: 34%; color: #475569; }
        .bar { height: 4px; background: #05214f; margin-bottom: 10px; }
        .sign { margin-top: 22px; width: 100%; }
        .sign td { width: 50%; vertical-align: top; padding-right: 14px; }
        .line { border-bottom: 1px solid #94a3b8; height: 26px; }
        .stamp { border: 1.5px solid #059669; color: #065f46; padding: 6px 8px; margin-top: 4px; font-size: 9.5px; }
        .muted { color: #64748b; font-size: 9px; }
    </style>
</head>
<body>
    <div class="bar"></div>
    <h1>Contract of Employment</h1>
    <div class="sub">Made under the Employment Code Act No. 3 of 2019 of the Laws of Zambia • Ref. C-{{ str_pad($doc->id, 5, '0', STR_PAD_LEFT) }}</div>

    <h2>1. The parties</h2>
    <table class="kv">
        <tr><td class="k">Employer</td><td><strong>{{ $v('employer.name') }}</strong>@if(data_get($p, 'employer.tpin')) (TPIN {{ data_get($p, 'employer.tpin') }})@endif<br>{!! nl2br(e($v('employer.address'))) !!}</td></tr>
        <tr><td class="k">Employee</td><td><strong>{{ $v('employee.full_name') }}</strong>, NRC {{ $v('employee.nrc') }}<br>{!! nl2br(e($v('employee.address'))) !!}</td></tr>
    </table>

    <h2>2. The job</h2>
    <table class="kv">
        <tr><td class="k">Job title</td><td>{{ $v('job.title') }}@if(data_get($p, 'job.department')), {{ data_get($p, 'job.department') }}@endif</td></tr>
        @if(data_get($p, 'job.reports_to'))<tr><td class="k">Reports to</td><td>{{ data_get($p, 'job.reports_to') }}</td></tr>@endif
        <tr><td class="k">Place of work</td><td>{{ $v('job.place_of_work') }}</td></tr>
        <tr><td class="k">Main duties</td><td>{!! nl2br(e($v('job.duties'))) !!}<br><span class="muted">The employee will also carry out other reasonable duties that fit the job.</span></td></tr>
    </table>

    <h2>3. Start and length of employment</h2>
    <table class="kv">
        <tr><td class="k">Type of contract</td><td>{{ \App\Models\ContractDocument::CONTRACT_TYPES[$type] ?? ucfirst((string) $type) }}</td></tr>
        <tr><td class="k">Start date</td><td>{{ $date('term.start_date') }}</td></tr>
        @if($type === 'fixed_term')<tr><td class="k">End date</td><td>{{ $date('term.end_date') }}</td></tr>@endif
        @if((int) data_get($p, 'term.probation_months') > 0)
            <tr><td class="k">Probation</td><td>{{ (int) data_get($p, 'term.probation_months') }} {{ Str::plural('month', (int) data_get($p, 'term.probation_months')) }} from the start date.</td></tr>
        @endif
    </table>

    <h2>4. Pay</h2>
    <table class="kv">
        <tr><td class="k">Basic pay</td><td>{{ $money('pay.basic_salary') }} per month</td></tr>
        @foreach(['housing_allowance' => 'Housing allowance', 'transport_allowance' => 'Transport allowance', 'other_allowances' => 'Other allowances'] as $key => $label)
            @if((float) data_get($p, "pay.$key") > 0)<tr><td class="k">{{ $label }}</td><td>{{ $money("pay.$key") }} per month</td></tr>@endif
        @endforeach
        @if($type === 'fixed_term' && (float) data_get($p, 'pay.gratuity_percent') > 0)
            <tr><td class="k">Gratuity</td><td>{{ rtrim(rtrim(number_format((float) data_get($p, 'pay.gratuity_percent'), 2), '0'), '.') }}% of basic pay earned, paid at the end of the contract.</td></tr>
        @endif
        <tr><td class="k">When paid</td><td>{{ $v('pay.pay_day') }}</td></tr>
        <tr><td class="k">How paid</td><td>{{ $v('pay.payment_method') }}</td></tr>
        <tr><td class="k">Deductions</td><td>PAYE, NAPSA and NHIMA as required by law. Other deductions only with the employee's written consent.</td></tr>
    </table>

    <h2>5. Hours of work</h2>
    <table class="kv">
        <tr><td class="k">Normal hours</td><td>{{ $v('hours.hours_per_week') }} hours a week, {{ $v('hours.days') }}</td></tr>
        <tr><td class="k">Overtime</td><td>{!! nl2br(e($v('hours.overtime'))) !!}</td></tr>
    </table>

    <h2>6. Leave</h2>
    <table class="kv">
        <tr><td class="k">Annual leave</td><td>{{ $v('leave.annual_days_per_month') }} days for each month worked, on full pay.</td></tr>
        <tr><td class="k">Other leave</td><td>{!! nl2br(e($v('leave.other'))) !!}</td></tr>
    </table>

    <h2>7. Ending the contract</h2>
    <table class="kv">
        <tr><td class="k">Notice</td><td>Either party may end this contract by giving {{ $v('notice.notice_days') }} days' written notice, or pay in place of notice, subject to the Employment Code Act.</td></tr>
    </table>

    @if(data_get($p, 'other.benefits') || data_get($p, 'other.terms'))
        <h2>8. Other terms</h2>
        <table class="kv">
            @if(data_get($p, 'other.benefits'))<tr><td class="k">Benefits</td><td>{!! nl2br(e(data_get($p, 'other.benefits'))) !!}</td></tr>@endif
            @if(data_get($p, 'other.terms'))<tr><td class="k">General</td><td>{!! nl2br(e(data_get($p, 'other.terms'))) !!}</td></tr>@endif
        </table>
    @endif

    <table class="sign">
        <tr>
            <td>
                <strong>For the employer</strong><br>
                {{ $v('signatory.name') }}, {{ $v('signatory.title') }}
                <div class="line"></div>
                <span class="muted">Signature and date</span>
            </td>
            <td>
                <strong>Employee</strong><br>
                {{ $v('employee.full_name') }}
                @if($doc->status === 'accepted')
                    <div class="stamp">
                        <strong>Signed electronically</strong> by typing the name "{{ $doc->accepted_name }}"<br>
                        {{ $doc->accepted_at->timezone(config('app.timezone'))->format('j F Y, H:i') }} • IP {{ $doc->accepted_ip ?? 'unknown' }}<br>
                        via the ZamSmart Payroll employee portal
                    </div>
                @else
                    <div class="line"></div>
                    <span class="muted">Signature and date</span>
                @endif
            </td>
        </tr>
    </table>
    @include('pdf._brand-footer', ['company' => $company ?? null])
</body>
</html>
