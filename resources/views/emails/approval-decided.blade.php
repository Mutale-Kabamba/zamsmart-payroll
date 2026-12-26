@extends('emails.layouts.base')

@section('preheader', ($approved ? 'Approved: ' : 'Not approved: ').$summary)
@section('eyebrow', $approved ? 'Approved' : 'Not approved')
@section('title', $approved ? 'Good news —' : 'Update on')
@section('subtitle', $approved ? 'it\'s approved.' : 'your request.')

@section('content')
    <p style="margin:0 0 16px 0;">Hello {{ strtok($recipient->name, ' ') }},</p>
    <p style="margin:0 0 6px 0; font-weight:600; color:#05214f;">{{ $summary }}</p>
    <p style="margin:0 0 20px 0;">{{ $approved ? 'has been approved.' : 'was not approved.' }}</p>
    @if($note)
        <p style="margin:0 0 20px 0; font-size:14px; color:#475569;"><strong style="color:#334155;">Note:</strong> {{ $note }}</p>
    @endif
    <p style="margin:0; font-size:14px; color:#64748b;">Sign in to ZamSmart Payroll to see the details.</p>
@endsection
