@extends('emails.layouts.base')

@section('preheader', $inviter->name.' added you to '.$companyName.'.')
@section('eyebrow', 'Team access')
@section('title', $companyName)
@section('subtitle', 'is now in your company menu.')

@section('content')
    <p style="margin:0 0 16px 0;">Hello {{ $member->name }},</p>
    <p style="margin:0 0 16px 0;"><strong style="color:#05214f;">{{ $inviter->name }}</strong> gave you access to <strong style="color:#05214f;">{{ $companyName }}</strong> as <strong>{{ $roleLabel }}</strong>. Sign in with your usual ZamSmart email and password, then pick {{ $companyName }} from the company menu at the top of the sidebar.</p>

    @include('emails.partials.button', ['url' => $url, 'label' => 'Sign in'])

    <p style="margin:20px 0 0 0; font-size:14px; color:#64748b;">Not expecting this? You can ignore it, or ask {{ $inviter->name }} to remove your access.</p>
@endsection
