@php
    $brand = $brand ?? \App\Support\CompanyBrand::for($company ?? null);
    $template = $template ?? $brand['email_template'];
    $primary = $brand['primary'];
    $accent = $brand['accent'];
    $orgName = ($company?->name) ?: 'ZamSmart Payroll';
    $subjectTitle = $heading ?? 'Your Payslip is Ready';
    $bodyHtml = $bodyHtml ?? '<p style="margin:0 0 12px;color:#334155;">Hello <strong>Chanda Mwale</strong>,</p><p style="margin:0 0 12px;color:#334155;">Your payslip for <strong>December 2026</strong> has been generated and is attached as a PDF.</p><p style="margin:16px 0;padding:12px 16px;background:#f8fafc;border-left:4px solid '.$accent.';color:#0f172a;"><strong>Net Pay:</strong> ZMW 12,450.00</p><p style="margin:0;color:#64748b;font-size:13px;">Thank you for being part of '.$orgName.'.</p>';
    $footerLine = $brand['show_zamsmart_footer']
        ? 'ZamSmart Payroll · '.$brand['slogan']
        : ($brand['footer_text'] ?: $orgName);

    $cardBg = $template === 'warm_friendly' ? '#ffffff' : '#ffffff';
    $outerBg = match($template) {
        'minimal_clean' => '#ffffff',
        'warm_friendly' => '#f8f5f0',
        'executive_dark' => '#0f172a',
        default => '#f1f5f9',
    };
    $cardRadius = $template === 'warm_friendly' ? '16px' : ($template === 'minimal_clean' ? '0px' : '10px');
    $pad = $template === 'compact_utility' ? '16px 20px' : '28px 32px';
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $subjectTitle }}</title>
</head>
<body style="margin:0;padding:0;background:{{ $outerBg }};font-family:Arial,Helvetica,sans-serif;">
<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background:{{ $outerBg }};padding:{{ $template === 'compact_utility' ? '12px' : '28px 12px' }};">
    <tr>
        <td align="center">
            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:580px;background:{{ $cardBg }};border-radius:{{ $cardRadius }};overflow:hidden;border:{{ $template === 'corporate_ledger' ? '2px solid '.$primary : ($template === 'minimal_clean' ? '1px solid #e2e8f0' : '1px solid #e2e8f0') }};{{ $template === 'modern_split' ? 'border-left:6px solid '.$primary.';' : '' }}">

                @if($template === 'classic_navy')
                    <tr>
                        <td style="background:{{ $primary }};padding:20px 32px;border-bottom:4px solid {{ $accent }};">
                            <span style="font-size:18px;font-weight:700;color:#ffffff;">{{ $orgName }}</span>
                        </td>
                    </tr>
                @elseif($template === 'minimal_clean')
                    <tr>
                        <td style="border-top:4px solid {{ $accent }};padding:24px 32px 12px;">
                            <span style="font-size:14px;font-weight:700;color:{{ $primary }};text-transform:uppercase;letter-spacing:1px;">{{ $orgName }}</span>
                        </td>
                    </tr>
                @elseif($template === 'modern_split')
                    <tr>
                        <td style="padding:22px 28px 14px;border-bottom:1px solid #e2e8f0;">
                            <table width="100%" cellspacing="0" cellpadding="0">
                                <tr>
                                    <td style="font-size:16px;font-weight:700;color:{{ $primary }};">{{ $orgName }}</td>
                                    <td align="right" style="font-size:11px;color:{{ $accent }};font-weight:700;text-transform:uppercase;">PAYROLL</td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                @elseif($template === 'bold_banner')
                    <tr>
                        <td align="center" style="background:{{ $primary }};padding:34px 28px;color:#ffffff;">
                            <div style="font-size:11px;letter-spacing:2px;text-transform:uppercase;color:{{ $accent }};font-weight:700;margin-bottom:8px;">{{ $orgName }}</div>
                            <div style="font-size:24px;font-weight:700;line-height:1.2;">{{ $subjectTitle }}</div>
                        </td>
                    </tr>
                @elseif($template === 'corporate_ledger')
                    <tr>
                        <td style="background:#f8fafc;padding:18px 28px;border-bottom:2px solid {{ $primary }};">
                            <span style="font-size:16px;font-weight:700;color:{{ $primary }};">{{ $orgName }}</span>
                            <span style="float:right;font-size:12px;color:#64748b;">Official Statement</span>
                        </td>
                    </tr>
                @elseif($template === 'executive_dark')
                    <tr>
                        <td style="background:#0f172a;padding:24px 32px;border-bottom:2px solid {{ $accent }};">
                            <span style="font-size:17px;font-weight:700;color:#ffffff;letter-spacing:0.5px;">{{ $orgName }}</span>
                        </td>
                    </tr>
                @elseif($template === 'warm_friendly')
                    <tr>
                        <td style="background:{{ $accent }}22;padding:24px 32px;border-bottom:1px solid {{ $accent }}44;">
                            <span style="font-size:17px;font-weight:700;color:{{ $primary }};">{{ $orgName }}</span>
                        </td>
                    </tr>
                @else {{-- compact_utility --}}
                    <tr>
                        <td style="background:{{ $primary }};padding:12px 20px;">
                            <span style="font-size:14px;font-weight:700;color:#ffffff;">{{ $orgName }}</span>
                        </td>
                    </tr>
                @endif

                <tr>
                    <td style="padding:{{ $pad }};font-size:{{ $template === 'compact_utility' ? '13px' : '14px' }};line-height:1.6;">
                        @if($template !== 'bold_banner')
                            <h1 style="margin:0 0 14px;font-size:{{ $template === 'compact_utility' ? '17px' : '20px' }};color:{{ $primary }};">{{ $subjectTitle }}</h1>
                        @endif
                        {!! $bodyHtml !!}
                    </td>
                </tr>

                <tr>
                    <td style="background:{{ $brand['show_zamsmart_footer'] ? '#05214f' : '#f8fafc' }};padding:14px 28px;border-top:1px solid #e2e8f0;font-size:11px;color:{{ $brand['show_zamsmart_footer'] ? '#cbd5e1' : '#64748b' }};text-align:center;">
                        {{ $footerLine }}
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
</body>
</html>
