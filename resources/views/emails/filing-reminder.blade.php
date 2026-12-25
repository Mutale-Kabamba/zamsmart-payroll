@extends('emails.layouts.base')

@section('preheader', 'Statutory returns for '.$companyName.' need attention.')
@section('eyebrow', 'Compliance reminder')
@section('title', 'Returns')
@section('subtitle', 'to file and pay.')

@section('content')
    <p style="margin:0 0 16px 0;">These returns for <strong style="color:#05214f;">{{ $companyName }}</strong> are not yet marked as filed and paid:</p>
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse; margin:0 0 24px 0; font-size:14px;">
        @foreach($items as $item)
            <tr>
                <td style="padding:8px 0; border-bottom:1px solid #e2e8f0;"><strong style="color:#05214f;">{{ $item['label'] }}</strong> — {{ $item['period_label'] }}</td>
                <td style="padding:8px 0; border-bottom:1px solid #e2e8f0; text-align:right;">K {{ number_format($item['amount'], 2) }}</td>
                <td style="padding:8px 0 8px 12px; border-bottom:1px solid #e2e8f0; text-align:right; color:{{ $item['overdue'] ? '#be123c' : '#b45309' }}; white-space:nowrap;">{{ $item['overdue'] ? 'Overdue since' : 'Due' }} {{ $item['due'] }}</td>
            </tr>
        @endforeach
    </table>

    @include('emails.partials.button', ['url' => $url, 'label' => 'Open compliance centre'])

    <p style="margin:20px 0 0 0; font-size:14px; color:#64748b;">Late returns attract penalties and interest. Once filed and paid, record the receipt number in ZamSmart and these reminders stop.</p>
@endsection
