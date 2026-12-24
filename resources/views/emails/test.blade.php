@extends('emails.layouts.base')

@php $font = "'Titillium Web','Segoe UI',Helvetica,Arial,sans-serif"; @endphp

@section('preheader', 'Email delivery is working. Payslips and document requests will be sent from this account.')
@section('eyebrow', 'Email delivery')
@section('title', 'It works!')
@section('subtitle', 'Your email is connected.')

@section('content')
    <p style="margin:0 0 24px 0;">This is a test email from ZamSmart Payroll. If you can read it, payslips and document requests will reach your employees from this account.</p>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 28px 0; font-family:{{ $font }}; font-size:15px;">
        <tr>
            <td style="padding:12px 0; border-bottom:1px solid #e2e8f0; color:#64748b;">Sent from</td>
            <td align="right" style="padding:12px 0; border-bottom:1px solid #e2e8f0; color:#05214f; font-weight:600;">{{ $fromName }} &lt;{{ $fromAddress }}&gt;</td>
        </tr>
        <tr>
            <td style="padding:12px 0; border-bottom:1px solid #e2e8f0; color:#64748b;">Mailer</td>
            <td align="right" style="padding:12px 0; border-bottom:1px solid #e2e8f0; color:#05214f; font-weight:600;">{{ strtoupper($mailer) }}</td>
        </tr>
        <tr>
            <td style="padding:12px 0; color:#64748b;">Sent at</td>
            <td align="right" style="padding:12px 0; color:#05214f; font-weight:600;">{{ $sentAt->format('j M Y, H:i') }}</td>
        </tr>
    </table>

    <p style="margin:0 0 20px 0; font-size:14px; color:#64748b;">Didn't land in the inbox? Check the spam folder and mark it as "Not spam", so future payroll emails arrive normally.</p>

    @include('emails.partials.button', ['url' => route('settings.index'), 'label' => 'Back to settings'])
@endsection
