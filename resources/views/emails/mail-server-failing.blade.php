@extends('emails.layouts.base')

@section('preheader', 'Emails are going out through ZamSmart\'s server until your mail server is fixed.')
@section('eyebrow', 'Email sender')
@section('title', 'Your mail server needs attention')
@section('subtitle', $company->name)

@section('content')
    <p style="margin:0 0 16px 0;">Hello,</p>
    <p style="margin:0 0 16px 0;">Your own mail server refused {{ $company->name }}'s last few emails, so we've switched back to ZamSmart's server. Payslips and other emails are still being delivered, from <strong style="color:#05214f;">{{ $company->name }} via ZamSmart</strong>.</p>
    @if ($error)
        <p style="margin:0 0 16px 0; font-size:14px; color:#64748b;">The server said: {{ \Illuminate\Support\Str::limit($error, 300) }}</p>
    @endif
    <p style="margin:0 0 16px 0;">Check the server with your IT team, then reply to this email or contact ZamSmart support to switch your own server back on.</p>
@endsection
