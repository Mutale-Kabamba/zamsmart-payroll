@extends('emails.layouts.base')

@php
    $count = $documents->count();
    $font = "'Titillium Web','Segoe UI',Helvetica,Arial,sans-serif";
    $earliestDue = $documents->pluck('due_date')->filter()->sort()->first();
@endphp

@section('preheader', $count === 1
    ? "Please upload your {$documents->first()->title} in the self-service portal."
    : "Please upload {$count} documents in the self-service portal.")
@section('eyebrow', 'Action required')
@section('title', $count === 1 ? 'Document' : $count.' documents')
@section('subtitle', 'requested by HR.')

@section('content')
    <p style="margin:0 0 16px 0;">Hello {{ $employee->first_name }},</p>
    <p style="margin:0 0 28px 0;">
        HR has asked you to upload the following {{ $count === 1 ? 'document' : 'documents' }} through your self-service portal.
        @if($earliestDue)
            Please do this by <strong style="color:#05214f;">{{ $earliestDue->format('j F Y') }}</strong>.
        @endif
    </p>

    {{-- Requested documents --}}
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 28px 0; font-family:{{ $font }};">
        @foreach($documents as $i => $doc)
            <tr>
                <td style="padding:0 0 12px 0;">
                    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                        <tr>
                            <td width="44" valign="top" bgcolor="#f1f6fd" style="background-color:#f1f6fd; border-left:4px solid #4aa8ff; padding:16px 0 16px 14px; font-size:22px; font-weight:300; color:#4aa8ff;">
                                {{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}
                            </td>
                            <td valign="top" bgcolor="#f1f6fd" style="background-color:#f1f6fd; padding:16px 18px 16px 12px;">
                                <p style="margin:0; font-size:16px; font-weight:600; color:#05214f;">{{ $doc->title }}</p>
                                @if($doc->instructions)
                                    <p style="margin:4px 0 0 0; font-size:14px; line-height:1.5; color:#475569;">{{ $doc->instructions }}</p>
                                @endif
                                @if($doc->due_date)
                                    <p style="margin:8px 0 0 0;">
                                        <span style="display:inline-block; background-color:#fffbeb; border:1px solid #fde68a; color:#b45309; font-size:12px; font-weight:600; padding:2px 8px;">Due {{ $doc->due_date->format('j M Y') }}</span>
                                    </p>
                                @endif
                            </td>
                        </tr>
                    </table>
                </td>
            </tr>
        @endforeach
    </table>

    @include('emails.partials.button', ['url' => route('portal.index'), 'label' => 'Upload in my portal'])

    {{-- How to --}}
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:24px 0 0 0; border-top:1px solid #e2e8f0;">
        <tr>
            <td style="padding:20px 0 0 0; font-family:{{ $font }}; font-size:14px; line-height:1.6; color:#64748b;">
                <p style="margin:0 0 8px 0; font-size:12px; font-weight:600; letter-spacing:2px; text-transform:uppercase; color:#05214f;">How to upload</p>
                1. Sign in to your self-service portal.<br>
                2. Find the request under <strong style="color:#334155;">My Documents</strong>.<br>
                3. Upload a clear PDF or photo. HR will review it and let you know if anything else is needed.
            </td>
        </tr>
    </table>
@endsection
