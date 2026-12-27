@extends('emails.layouts.base')

@section('preheader', $employer->name.' has set up your ZamSmart Payroll portal login.')
@section('eyebrow', 'Employee portal')
@section('title', 'Your portal')
@section('subtitle', 'login is ready.')

@section('content')
    <p style="margin:0 0 16px 0;">Hello {{ strtok($user->name, ' ') }},</p>
    <p style="margin:0 0 24px 0;"><strong style="color:#05214f;">{{ $employer->name }}</strong> has set up a ZamSmart Payroll portal account for you, where you can view your payslips, request leave and upload documents.</p>

    <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="margin:0 0 24px 0; background:#f1f6fd; border-left:4px solid #4aa8ff;">
        <tr><td style="padding:16px 20px; font-size:14px; color:#334155;">
            <p style="margin:0 0 4px 0; font-size:11px; letter-spacing:2px; text-transform:uppercase; color:#64748b;">Sign-in email</p>
            <p style="margin:0 0 14px 0; font-size:16px; font-weight:bold; color:#05214f;">{{ $user->email }}</p>
            <p style="margin:0 0 4px 0; font-size:11px; letter-spacing:2px; text-transform:uppercase; color:#64748b;">Temporary password</p>
            <p style="margin:0; font-size:18px; font-weight:bold; color:#05214f; font-family:Consolas,'Courier New',monospace; letter-spacing:1px;">{{ $temporaryPassword }}</p>
        </td></tr>
    </table>

    @if($verifyUrl)
        <p style="margin:0 0 20px 0;">First, confirm that this is your email address:</p>
        @include('emails.partials.button', ['url' => $verifyUrl, 'label' => 'Confirm my email'])
        <p style="margin:20px 0 0 0; font-size:14px; color:#64748b;">The confirmation link expires in {{ $expiry }}. If it has expired, just sign in with the details above and request a new link.</p>
    @else
        @include('emails.partials.button', ['url' => \App\Support\CompanyBrand::loginUrl($employer), 'label' => 'Sign in'])
    @endif

    <p style="margin:16px 0 0 0; font-size:14px; color:#64748b;">You'll be asked to choose your own password the first time you sign in. Keep this email private, and delete it once you've changed your password.</p>
@endsection
