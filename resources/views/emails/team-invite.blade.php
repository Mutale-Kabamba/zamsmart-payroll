@extends('emails.layouts.base')

@section('preheader', $inviter->name.' added you to '.$member->company->name.' on ZamSmart Payroll.')
@section('eyebrow', 'Team invitation')
@section('title', 'You\'ve been')
@section('subtitle', 'added to the team.')

@section('content')
    <p style="margin:0 0 16px 0;">Hello {{ strtok($member->name, ' ') }},</p>
    <p style="margin:0 0 24px 0;"><strong style="color:#05214f;">{{ $inviter->name }}</strong> has added you to <strong style="color:#05214f;">{{ $member->company->name }}</strong> on ZamSmart Payroll as <strong style="color:#05214f;">{{ $member->roleLabel() }}</strong>. Create your password to sign in.</p>

    @include('emails.partials.button', ['url' => $setPasswordUrl, 'label' => 'Create my password'])

    <p style="margin:20px 0 0 0; font-size:14px; color:#64748b;">This link expires in 3 days. Your sign-in email is <strong style="color:#334155;">{{ $member->email }}</strong>. If you weren't expecting this, you can ignore this email.</p>
@endsection
