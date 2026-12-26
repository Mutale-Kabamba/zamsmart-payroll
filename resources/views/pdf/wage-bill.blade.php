<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<style>
    @page { margin: 18px 20px; }
    body { font-family: DejaVu Sans, sans-serif; font-size: 7.5px; color: #0f172a; }
    .header { width: 100%; border-bottom: 2px solid #05214f; padding-bottom: 8px; margin-bottom: 10px; }
    .header td { vertical-align: top; }
    .title { font-size: 14px; font-weight: bold; color: #05214f; margin: 0; }
    .sub { color: #475569; font-size: 8px; margin-top: 2px; }
    .badge { display: inline-block; padding: 2px 7px; font-size: 7.5px; font-weight: bold; border-radius: 3px; background: #fef3c7; color: #92400e; }
    .badge-ok { background: #d1fae5; color: #065f46; }
    .summary { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
    .summary td { border: 1px solid #cbd5e1; padding: 5px 7px; background: #f8fafc; }
    .summary .lbl { display: block; font-size: 6.5px; color: #64748b; text-transform: uppercase; }
    .summary .val { font-size: 9px; font-weight: bold; color: #05214f; }
    .grid { width: 100%; border-collapse: collapse; }
    .grid th { background: #05214f; color: #ffffff; padding: 4px 3px; font-size: 6.5px; text-transform: uppercase; text-align: right; }
    .grid th.left { text-align: left; }
    .grid td { border-bottom: 1px solid #e2e8f0; padding: 3.5px 3px; text-align: right; }
    .grid td.left { text-align: left; }
    .grid tfoot td { border-top: 2px solid #05214f; background: #f1f5f9; font-weight: bold; padding: 5px 3px; }
    .sigs { width: 100%; margin-top: 18px; }
    .sigs td { width: 33.3%; padding: 0 12px 0 0; }
    .sig-line { border-top: 1px solid #64748b; margin-top: 24px; padding-top: 3px; font-size: 7.5px; color: #334155; }
</style>
</head>
<body>
@php $fmt = fn ($v) => number_format((float) $v, 2); @endphp

<table class="header">
    <tr>
        <td>
            <p class="title">{{ $company?->name }} — Wage Bill Report</p>
            <p class="sub">
                TPIN: {{ $company?->tpin ?: '—' }}
                @if($company?->napsa_employer_no) | NAPSA: {{ $company->napsa_employer_no }} @endif
                @if($company?->nhima_employer_no) | NHIMA: {{ $company->nhima_employer_no }} @endif
            </p>
        </td>
        <td style="text-align: right;">
            <span class="badge {{ $run->isLocked() ? 'badge-ok' : '' }}">{{ $run->isLocked() ? strtoupper($run->status) : 'DRAFT — FOR REVIEW ONLY' }}</span>
            <p class="sub">{{ $run->displayName() }} | Pay Date: {{ $run->pay_date->format('d M Y') }}</p>
            <p class="sub">Generated: {{ now()->format('d M Y H:i') }} (ZMW)</p>
        </td>
    </tr>
</table>

<table class="summary">
    <tr>
        <td><span class="lbl">Headcount</span><span class="val">{{ $totals['headcount'] }}</span></td>
        <td><span class="lbl">Total Gross</span><span class="val">K {{ $fmt($totals['gross']) }}</span></td>
        <td><span class="lbl">Employee Deductions</span><span class="val">K {{ $fmt($totals['total_deductions']) }}</span></td>
        <td><span class="lbl">Total Net Pay</span><span class="val">K {{ $fmt($totals['net']) }}</span></td>
        <td><span class="lbl">Employer Contrib.</span><span class="val">K {{ $fmt($totals['napsa_er'] + $totals['nhima_er'] + $totals['sdl'] + $totals['wcfcb'] + $totals['benefit_er']) }}</span></td>
        <td style="background:#05214f;"><span class="lbl" style="color:#7cc0ff;">Total Wage Bill Cost</span><span class="val" style="color:#fff;">K {{ $fmt($totals['employer_cost']) }}</span></td>
    </tr>
</table>

<table class="grid">
    <thead>
        <tr>
            <th class="left">Staff No</th>
            <th class="left">Full Name</th>
            <th>Basic</th>
            <th>Hous.</th>
            <th>Transp.</th>
            <th>OT</th>
            <th>Other</th>
            <th>Gross</th>
            <th>PAYE</th>
            <th>NAPSA</th>
            <th>NHIMA</th>
            <th>Vol/Ln</th>
            <th>Net Pay</th>
            <th>N.Er</th>
            <th>NH.Er</th>
            <th>SDL</th>
            <th>WCFCB</th>
            <th>Ben.Er</th>
            <th>Total Cost</th>
        </tr>
    </thead>
    <tbody>
        @foreach($rows as $r)
            <tr>
                <td class="left">{{ $r['staff_no'] }}</td>
                <td class="left">{{ $r['full_name'] }}</td>
                <td>{{ $fmt($r['basic']) }}</td>
                <td>{{ $fmt($r['housing']) }}</td>
                <td>{{ $fmt($r['transport']) }}</td>
                <td>{{ $fmt($r['overtime']) }}</td>
                <td>{{ $fmt($r['other_earnings']) }}</td>
                <td><strong>{{ $fmt($r['gross']) }}</strong></td>
                <td>{{ $fmt($r['paye']) }}</td>
                <td>{{ $fmt($r['napsa_emp']) }}</td>
                <td>{{ $fmt($r['nhima_emp']) }}</td>
                <td>{{ $fmt($r['voluntary']) }}</td>
                <td><strong>{{ $fmt($r['net']) }}</strong></td>
                <td>{{ $fmt($r['napsa_er']) }}</td>
                <td>{{ $fmt($r['nhima_er']) }}</td>
                <td>{{ $fmt($r['sdl']) }}</td>
                <td>{{ $fmt($r['wcfcb']) }}</td>
                <td>{{ $fmt($r['benefit_er']) }}</td>
                <td><strong>{{ $fmt($r['employer_cost']) }}</strong></td>
            </tr>
        @endforeach
    </tbody>
    <tfoot>
        <tr>
            <td colspan="2" class="left">TOTAL ({{ $totals['headcount'] }} staff)</td>
            <td>{{ $fmt($totals['basic']) }}</td>
            <td>{{ $fmt($totals['housing']) }}</td>
            <td>{{ $fmt($totals['transport']) }}</td>
            <td>{{ $fmt($totals['overtime']) }}</td>
            <td>{{ $fmt($totals['other_earnings']) }}</td>
            <td>{{ $fmt($totals['gross']) }}</td>
            <td>{{ $fmt($totals['paye']) }}</td>
            <td>{{ $fmt($totals['napsa_emp']) }}</td>
            <td>{{ $fmt($totals['nhima_emp']) }}</td>
            <td>{{ $fmt($totals['voluntary']) }}</td>
            <td>{{ $fmt($totals['net']) }}</td>
            <td>{{ $fmt($totals['napsa_er']) }}</td>
            <td>{{ $fmt($totals['nhima_er']) }}</td>
            <td>{{ $fmt($totals['sdl']) }}</td>
            <td>{{ $fmt($totals['wcfcb']) }}</td>
            <td>{{ $fmt($totals['benefit_er']) }}</td>
            <td>{{ $fmt($totals['employer_cost']) }}</td>
        </tr>
    </tfoot>
</table>

<table class="sigs">
    <tr>
        <td><div class="sig-line"><strong>Prepared by:</strong> {{ $run->creator?->name ?? '_________________________' }}</div></td>
        <td><div class="sig-line"><strong>Reviewed by:</strong> _________________________</div></td>
        <td><div class="sig-line"><strong>Approved by:</strong> {{ $run->approver ? $run->approver->name.' ('.$run->approved_at?->format('d M Y').')' : '_________________________' }}</div></td>
    </tr>
</table>
@include('pdf._brand-footer', ['company' => $company ?? null])
</body>
</html>
