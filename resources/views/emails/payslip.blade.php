@extends('emails.layouts.base')

@php
    $run = $item->payrollRun;
    $employee = $item->employee;
    $periodLabel = rescue(fn () => \Illuminate\Support\Carbon::createFromFormat('Y-m', $run->period)->format('F Y'), $run->period, false);
    $k = fn ($v) => 'K '.number_format((float) $v, 2);
    $font = "'Titillium Web','Segoe UI',Helvetica,Arial,sans-serif";

    $deductions = array_filter([
        'PAYE' => (float) $item->paye,
        'NAPSA' => (float) $item->napsa_employee,
        'NHIMA' => (float) $item->nhima_employee,
        'Other deductions' => (float) $item->voluntary_deductions_total,
    ], fn ($v) => $v > 0);
@endphp

@section('preheader', "Your {$periodLabel} payslip is attached. Net pay: K ".number_format((float) $item->net_pay, 2).'.')
@section('eyebrow', 'Payslip · '.$periodLabel)
@section('title', 'Your payslip')
@section('subtitle', 'is ready.')

@section('content')
    <p style="margin:0 0 16px 0;">Hello {{ $employee->first_name }},</p>
    <p style="margin:0 0 28px 0;">Your payslip for <strong style="color:#05214f;">{{ $periodLabel }}</strong> is attached to this email as a PDF.@if($run->pay_date) Salary is paid on <strong style="color:#05214f;">{{ $run->pay_date->format('j F Y') }}</strong>.@endif</p>

    {{-- Net pay highlight --}}
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 24px 0;">
        <tr>
            <td bgcolor="#05214f" style="background-color:#05214f; border-left:4px solid #4aa8ff; padding:22px 24px;">
                <p style="margin:0; font-family:{{ $font }}; font-size:12px; font-weight:600; letter-spacing:2px; text-transform:uppercase; color:#7cc0ff;">Net pay</p>
                <p style="margin:4px 0 0 0; font-family:{{ $font }}; font-size:34px; line-height:1.1; font-weight:700; color:#ffffff;">{{ $k($item->net_pay) }}</p>
            </td>
        </tr>
    </table>

    {{-- Summary --}}
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 28px 0; font-family:{{ $font }}; font-size:15px;">
        <tr>
            <td style="padding:12px 0; border-bottom:1px solid #e2e8f0; color:#64748b;">Gross pay</td>
            <td align="right" style="padding:12px 0; border-bottom:1px solid #e2e8f0; color:#05214f; font-weight:600;">{{ $k($item->gross_pay) }}</td>
        </tr>
        @foreach($deductions as $label => $amount)
            <tr>
                <td style="padding:12px 0 12px 16px; border-bottom:1px solid #e2e8f0; color:#64748b;">{{ $label }}</td>
                <td align="right" style="padding:12px 0; border-bottom:1px solid #e2e8f0; color:#e11d48;">− {{ $k($amount) }}</td>
            </tr>
        @endforeach
        <tr>
            <td style="padding:12px 0; color:#64748b; font-weight:600;">Total deductions</td>
            <td align="right" style="padding:12px 0; color:#e11d48; font-weight:600;">− {{ $k($item->total_deductions) }}</td>
        </tr>
    </table>

    {{-- Attachment note --}}
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 28px 0;">
        <tr>
            <td bgcolor="#f1f6fd" style="background-color:#f1f6fd; padding:16px 20px; font-family:{{ $font }}; font-size:14px; color:#334155;">
                <span style="display:inline-block; background-color:#e11d48; color:#ffffff; font-size:10px; font-weight:700; padding:3px 6px; margin-right:10px; vertical-align:1px;">PDF</span>
                Payslip-{{ $employee->staff_no }}-{{ $run->period }}.pdf — the full breakdown of earnings, deductions and year-to-date totals.
            </td>
        </tr>
    </table>

    <p style="margin:0 0 20px 0;">Your past payslips, leave balance and annual P9 tax summary are always available in your self-service portal.</p>

    @include('emails.partials.button', ['url' => route('portal.index'), 'label' => 'Open my portal'])

    <p style="margin:20px 0 0 0; font-size:14px; color:#64748b;">If anything on your payslip looks wrong, reply to this email and HR will look into it.</p>
@endsection

@section('footer-note', 'This email contains confidential pay information intended only for '.$employee->first_name.' '.$employee->last_name.'.')
