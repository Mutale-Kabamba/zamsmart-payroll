@extends('emails.layouts.base')

@php $font = "'Titillium Web','Segoe UI',Helvetica,Arial,sans-serif"; @endphp

@section('preheader', $employer->name.' is waiting for verification.')
@section('eyebrow', 'Super Admin')
@section('title', $resubmitted ? 'Employer re-applied' : 'New employer')
@section('subtitle', 'awaiting verification.')

@section('content')
    <p style="margin:0 0 24px 0;"><strong style="color:#05214f;">{{ $employer->name }}</strong> {{ $resubmitted ? 'has corrected its application and applied again' : 'has signed up' }}. Please review the details and documents.</p>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 28px 0; font-family:{{ $font }}; font-size:15px;">
        @foreach([
            'TPIN' => $employer->tpin,
            'PACRA number' => $employer->pacra_number,
            'Contact email' => $employer->email,
            'Phone' => $employer->phone,
            'Submitted' => $employer->submitted_at?->format('j M Y, H:i'),
        ] as $label => $value)
            <tr>
                <td style="padding:10px 0; border-bottom:1px solid #e2e8f0; color:#64748b;">{{ $label }}</td>
                <td align="right" style="padding:10px 0; border-bottom:1px solid #e2e8f0; color:#05214f; font-weight:600;">{{ $value ?: '—' }}</td>
            </tr>
        @endforeach
    </table>

    @include('emails.partials.button', ['url' => route('platform.employers.show', $employer), 'label' => 'Review employer'])
@endsection
