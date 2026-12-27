@extends('emails.layouts.base')

@php
    $font = "'Titillium Web','Segoe UI',Helvetica,Arial,sans-serif";
    $copy = [
        'received' => ['Application', 'received.', 'We\'re verifying '.$employer->name.'. You\'ll hear from us by email.'],
        'approved' => ['You\'re', 'approved!', $employer->name.' is verified. Sign in to set up your team and run payroll.'],
        'rejected' => ['Application', 'needs attention.', 'We couldn\'t verify '.$employer->name.' yet. See the reason below.'],
        'suspended' => ['Account', 'suspended.', 'Access to ZamSmart Payroll for '.$employer->name.' is paused.'],
        'reactivated' => ['Welcome', 'back.', $employer->name.' is active again on ZamSmart Payroll.'],
    ][$event];
    $note = fn ($label, $text, $color) => '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 24px 0;"><tr><td style="background-color:#f8fafc; border-left:4px solid '.$color.'; padding:16px 20px; font-family:'.$font.'; font-size:15px; color:#334155;"><p style="margin:0 0 4px 0; font-size:12px; font-weight:600; letter-spacing:2px; text-transform:uppercase; color:'.$color.';">'.e($label).'</p>'.nl2br(e($text)).'</td></tr></table>';
@endphp

@section('preheader', $copy[2])
@section('eyebrow', 'Employer account')
@section('title', $copy[0])
@section('subtitle', $copy[1])

@section('content')
    <p style="margin:0 0 16px 0;">Hello {{ $firstName }},</p>

    @switch($event)
        @case('received')
            <p style="margin:0 0 24px 0;">Thank you for registering <strong style="color:#05214f;">{{ $employer->name }}</strong> on ZamSmart Payroll. Our team is now checking your company details and documents against PACRA and ZRA records.</p>
            <p style="margin:0 0 8px 0; font-size:12px; font-weight:600; letter-spacing:2px; text-transform:uppercase; color:#05214f;">What happens next</p>
            <p style="margin:0 0 24px 0; font-size:15px; color:#475569;">1. We review your application, usually within one to two working days.<br>2. You get an email when your account is approved.<br>3. You sign in, add your employees and run your first payroll.</p>
            @include('emails.partials.button', ['url' => route('account.status'), 'label' => 'Check application status'])
            @break

        @case('approved')
            <p style="margin:0 0 24px 0;"><strong style="color:#05214f;">{{ $employer->name }}</strong> has been verified. Your account is ready: add your employees, review your pay components and run your first payroll.</p>
            @include('emails.partials.button', ['url' => \App\Support\CompanyBrand::loginUrl($employer), 'label' => 'Sign in to get started'])
            @break

        @case('rejected')
            <p style="margin:0 0 24px 0;">We were unable to verify <strong style="color:#05214f;">{{ $employer->name }}</strong> with the information provided.</p>
            {!! $note('Reason', (string) $employer->rejection_reason, '#e11d48') !!}
            <p style="margin:0 0 24px 0;">You can correct your details or upload new documents and apply again from your account.</p>
            @include('emails.partials.button', ['url' => route('account.status'), 'label' => 'Update and re-apply'])
            @break

        @case('suspended')
            <p style="margin:0 0 24px 0;">Access to ZamSmart Payroll for <strong style="color:#05214f;">{{ $employer->name }}</strong> has been suspended. Your data is kept safe and is not deleted.</p>
            {!! $note('Reason', (string) $employer->suspended_reason, '#d97706') !!}
            <p style="margin:0;">To resolve this, reply to this email.</p>
            @break

        @case('reactivated')
            <p style="margin:0 0 24px 0;">Access for <strong style="color:#05214f;">{{ $employer->name }}</strong> has been restored. Everything is just as you left it.</p>
            @include('emails.partials.button', ['url' => \App\Support\CompanyBrand::loginUrl($employer), 'label' => 'Sign in'])
            @break
    @endswitch
@endsection
