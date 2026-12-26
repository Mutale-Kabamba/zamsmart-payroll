@extends('emails.layouts.base')

@section('preheader', $summary)
@section('eyebrow', 'Approval needed')
@section('title', 'Waiting for')
@section('subtitle', 'your approval.')

@section('content')
    <p style="margin:0 0 16px 0;">Hello {{ strtok($approver->name, ' ') }},</p>
    <p style="margin:0 0 12px 0;">This is waiting for you:</p>
    <p style="margin:0 0 6px 0; font-weight:600; color:#05214f;">{{ $summary }}</p>
    <p style="margin:0 0 24px 0; font-size:14px; color:#64748b;">{{ $stepLabel }}</p>

    @include('emails.partials.button', ['url' => $actionUrl, 'label' => 'Review & decide'])
@endsection
