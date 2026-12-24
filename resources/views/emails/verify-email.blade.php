@extends('emails.layouts.base')

@section('preheader', 'Confirm your email address to finish setting up ZamSmart Payroll.')
@section('eyebrow', 'Email verification')
@section('title', 'Confirm your')
@section('subtitle', 'email address.')

@section('content')
    <p style="margin:0 0 16px 0;">Hello {{ strtok($user->name, ' ') }},</p>
    @if($user->role === \App\Models\User::ROLE_EMPLOYEE && $user->company)
        <p style="margin:0 0 16px 0;"><strong style="color:#05214f;">{{ $user->company->name }}</strong> has set up a ZamSmart Payroll portal account for you, where you can view your payslips, request leave and upload documents.</p>
    @endif
    <p style="margin:0 0 24px 0;">Please confirm that <strong style="color:#05214f;">{{ $user->email }}</strong> is your email address. We use it to sign you in and to send you important account and payroll notices.</p>

    @include('emails.partials.button', ['url' => $verifyUrl, 'label' => 'Confirm my email'])

    <p style="margin:20px 0 0 0; font-size:14px; color:#64748b;">This link expires in {{ $expiry }}. If it has expired, sign in and request a new one. If you didn't create a ZamSmart Payroll account, you can ignore this email.</p>
@endsection
