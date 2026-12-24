@extends('emails.layouts.base')

@section('preheader', 'Create your password to sign in to the ZamSmart platform console.')
@section('eyebrow', 'Super Admin')
@section('title', 'Your console')
@section('subtitle', 'is ready.')

@section('content')
    <p style="margin:0 0 16px 0;">Hello {{ strtok($user->name, ' ') }},</p>
    <p style="margin:0 0 24px 0;">A ZamSmart Payroll <strong style="color:#05214f;">Super Admin</strong> account has been created for <strong style="color:#05214f;">{{ $user->email }}</strong>. From the platform console you verify employer sign-ups and maintain the national statutory rules.</p>

    @include('emails.partials.button', ['url' => $setPasswordUrl, 'label' => 'Create my password'])

    <p style="margin:20px 0 0 0; font-size:14px; color:#64748b;">This link expires in 3 days. If you didn't expect this email, don't click the link — tell whoever manages the ZamSmart server.</p>
@endsection
