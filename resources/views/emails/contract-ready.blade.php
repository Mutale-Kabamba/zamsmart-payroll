@extends('emails.layouts.base')

@section('preheader', 'Read and sign your employment contract with '.$companyName.'.')
@section('eyebrow', 'Employment contract')
@section('title', 'Your contract')
@section('subtitle', 'is ready to sign.')

@section('content')
    <p style="margin:0 0 16px 0;">Hello {{ $firstName }},</p>
    <p style="margin:0 0 24px 0;"><strong style="color:#05214f;">{{ $companyName }}</strong> has prepared your written contract of employment. Please sign in to your ZamSmart portal, read it carefully and sign it, or tell HR what you would like changed.</p>

    @include('emails.partials.button', ['url' => $portalUrl, 'label' => 'Read my contract'])

    <p style="margin:20px 0 0 0; font-size:14px; color:#64748b;">You can download a copy before you sign. If anything is unclear, speak to HR before signing.</p>
@endsection
