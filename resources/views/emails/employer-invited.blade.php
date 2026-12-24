@extends('emails.layouts.base')

@section('preheader', $employer->name.' is ready on ZamSmart Payroll. Create your password to sign in.')
@section('eyebrow', 'Welcome to ZamSmart')
@section('title', 'Your account')
@section('subtitle', 'is ready.')

@section('content')
    <p style="margin:0 0 16px 0;">Hello {{ strtok($user->name, ' ') }},</p>
    <p style="margin:0 0 24px 0;">ZamSmart has set up <strong style="color:#05214f;">{{ $employer->name }}</strong> on ZamSmart Payroll, with you as the administrator. Create your password to sign in, add your employees and run payroll.</p>

    @include('emails.partials.button', ['url' => $setPasswordUrl, 'label' => 'Create my password'])

    <p style="margin:20px 0 0 0; font-size:14px; color:#64748b;">This link expires in 3 days. Your sign-in email is <strong style="color:#334155;">{{ $user->email }}</strong>. If you weren't expecting this, you can ignore this email.</p>
@endsection
