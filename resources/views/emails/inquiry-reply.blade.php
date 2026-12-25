@extends('emails.layouts.base')

@section('preheader', \Illuminate\Support\Str::limit($reply->body, 120))
@section('eyebrow', 'ZamSmart Payroll')
@section('title', 'Reply to your')
@section('subtitle', 'enquiry.')

@section('content')
    <p style="margin:0 0 16px 0;">Hello {{ strtok($inquiry->name, ' ') }},</p>
    <div style="margin:0 0 24px 0; white-space:pre-line;">{{ $reply->body }}</div>
    <p style="margin:0 0 4px 0;">Kind regards,</p>
    <p style="margin:0 0 24px 0;"><strong style="color:#05214f;">{{ $reply->author?->name ?? 'The ZamSmart Payroll team' }}</strong><br><span style="color:#64748b;">ZamSmart Payroll</span></p>

    <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="background:#f1f6fd; border-left:4px solid #4aa8ff;">
        <tr><td style="padding:14px 18px; font-size:13px; color:#475569;">
            <p style="margin:0 0 6px 0; font-size:11px; letter-spacing:2px; text-transform:uppercase; color:#64748b;">Your message · {{ $inquiry->created_at->format('j M Y') }} · {{ $inquiry->topic }}</p>
            <p style="margin:0; white-space:pre-line;">{{ \Illuminate\Support\Str::limit($inquiry->message, 600) }}</p>
        </td></tr>
    </table>
    <p style="margin:16px 0 0 0; font-size:13px; color:#64748b;">Reply to this email to continue the conversation.</p>
@endsection
