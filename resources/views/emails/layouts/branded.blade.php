@php
    $brand = $brand ?? \App\Support\CompanyBrand::for($company ?? null);
    $template = $template ?? $brand['email_template'];
    $primary = $brand['primary'];
    $accent = $brand['accent'];
    $pal = $brand['palette'] ?? \App\Support\CompanyBrand::palette($primary, $accent);
    $onPrimary = $pal['on_primary'];
    $onAccent = $pal['on_accent'];
    $orgName = ($company?->name) ?: 'ZamSmart Payroll';
    $subjectTitle = $heading ?? 'Your Payslip is Ready';
    $periodLabel = $periodLabel ?? 'December 2026';
    $employeeName = $employeeName ?? 'Chanda Mwale';
    $netPayLabel = $netPayLabel ?? 'ZMW 12,450.00';
    $grossLabel = $grossLabel ?? 'ZMW 16,200.00';
    $deductionsLabel = $deductionsLabel ?? 'ZMW 3,750.00';
    $ctaText = $ctaText ?? 'Open Self-Service Portal';
    $ctaUrl = $ctaUrl ?? url('/portal');
    $hasCustomBody = isset($bodyHtml) && trim((string) $bodyHtml) !== '';
    $footerLine = $brand['show_zamsmart_footer']
        ? 'ZamSmart Payroll · '.$brand['slogan']
        : ($brand['footer_text'] ?: $orgName);

    $outerBg = match($template) {
        'minimal_clean' => '#f8fafc',
        'warm_friendly' => '#f3efe8',
        'executive_dark' => '#0b1220',
        'bold_banner' => '#eaf2ff',
        'modern_split' => '#edf2f7',
        'corporate_ledger' => '#eef2f6',
        'compact_utility' => '#f1f5f9',
        default => '#e8eef6',
    };
    $cardBorder = match($template) {
        'corporate_ledger' => "2px solid {$primary}",
        'executive_dark' => '1px solid #1e293b',
        'minimal_clean' => '1px solid #e2e8f0',
        'warm_friendly' => '1px solid #e6dfd5',
        default => '1px solid #dbe3ee',
    };
    $cardRadius = match($template) {
        'warm_friendly' => '18px',
        'bold_banner' => '14px',
        'minimal_clean' => '2px',
        'corporate_ledger' => '4px',
        default => '12px',
    };
    $pad = $template === 'compact_utility' ? '18px 22px' : '30px 36px';
    $cardBg = $template === 'executive_dark' ? '#111827' : '#ffffff';
    $bodyText = $template === 'executive_dark' ? '#e2e8f0' : '#334155';
    $mutedText = $template === 'executive_dark' ? '#94a3b8' : '#64748b';
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $subjectTitle }}</title>
</head>
<body style="margin:0;padding:0;background:{{ $outerBg }};font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Arial,Helvetica,sans-serif;-webkit-font-smoothing:antialiased;">
<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background:{{ $outerBg }};padding:{{ $template === 'compact_utility' ? '16px 10px' : '32px 14px' }};">
    <tr>
        <td align="center">
            {{-- Main 600px Email Container (Guide Element B) --}}
            <table role="presentation" width="100%" cellspacing="0" cellpadding="0"
                   style="max-width:600px;background:{{ $cardBg }};border-radius:{{ $cardRadius }};overflow:hidden;border:{{ $cardBorder }};box-shadow:0 12px 30px -12px rgba(5,33,79,0.16);{{ $template === 'modern_split' ? 'border-left:7px solid '.$primary.';' : '' }}">

                {{-- HEADER STYLES (Guide Element D) --}}
                @if($template === 'classic_navy')
                    {{-- Classic Navy: Deep brand header + crisp accent underline + micro tag --}}
                    <tr>
                        <td style="background:{{ $primary }};padding:26px 36px;border-bottom:4px solid {{ $accent }};">
                            <table width="100%" cellspacing="0" cellpadding="0">
                                <tr>
                                    <td style="font-size:19px;font-weight:800;color:#ffffff;letter-spacing:-0.2px;">{{ $orgName }}</td>
                                    <td align="right">
                                        <span style="display:inline-block;padding:4px 10px;border-radius:999px;background:rgba(255,255,255,0.14);color:#ffffff;font-size:10px;font-weight:700;letter-spacing:1px;text-transform:uppercase;">{{ $periodLabel }}</span>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                @elseif($template === 'minimal_clean')
                    {{-- Minimal Clean: Magazine editorial header with top rule + centered subtle nav strip --}}
                    <tr>
                        <td style="border-top:4px solid {{ $primary }};padding:26px 36px 16px;text-align:center;">
                            <div style="font-size:14px;font-weight:800;color:{{ $primary }};text-transform:uppercase;letter-spacing:2.5px;">{{ $orgName }}</div>
                        </td>
                    </tr>
                    <tr>
                        <td style="background:{{ $accent }}22;padding:9px 24px;text-align:center;border-top:1px solid {{ $accent }}44;border-bottom:1px solid {{ $accent }}44;">
                            <span style="font-size:10px;font-weight:700;color:{{ $primary }};letter-spacing:1.4px;text-transform:uppercase;">PAYSLIP &nbsp;·&nbsp; {{ $periodLabel }} &nbsp;·&nbsp; CONFIDENTIAL</span>
                        </td>
                    </tr>

                @elseif($template === 'modern_split')
                    {{-- Modern Split: Left brand stripe + structured two-column header --}}
                    <tr>
                        <td style="padding:26px 32px 18px;border-bottom:1px solid #e2e8f0;background:#ffffff;">
                            <table width="100%" cellspacing="0" cellpadding="0">
                                <tr>
                                    <td style="vertical-align:middle;">
                                        <div style="font-size:10px;font-weight:700;color:{{ $accent }};text-transform:uppercase;letter-spacing:1.5px;margin-bottom:4px;">Payroll Notice</div>
                                        <div style="font-size:19px;font-weight:800;color:{{ $primary }};">{{ $orgName }}</div>
                                    </td>
                                    <td align="right" style="vertical-align:middle;">
                                        <span style="display:inline-block;padding:6px 12px;border-radius:6px;background:{{ $primary }};color:#ffffff;font-size:11px;font-weight:700;">{{ $periodLabel }}</span>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                @elseif($template === 'bold_banner')
                    {{-- Bold Banner: Vibrant layered hero inspired by modern geometric blue template --}}
                    <tr>
                        <td style="background:{{ $primary }};padding:0;">
                            <table width="100%" cellspacing="0" cellpadding="0">
                                <tr>
                                    <td style="padding:36px 36px 30px;text-align:center;background:linear-gradient(135deg, {{ $primary }} 0%, {{ $accent }} 160%);">
                                        <div style="display:inline-block;margin-bottom:12px;padding:4px 12px;border-radius:999px;border:1px solid rgba(255,255,255,0.45);font-size:10px;letter-spacing:2px;text-transform:uppercase;color:#ffffff;font-weight:700;">{{ $orgName }}</div>
                                        <div style="font-size:26px;font-weight:800;line-height:1.2;color:#ffffff;margin-bottom:6px;">{{ $subjectTitle }}</div>
                                        <div style="font-size:13px;color:rgba(255,255,255,0.85);">Statement period: <strong>{{ $periodLabel }}</strong></div>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                @elseif($template === 'corporate_ledger')
                    {{-- Corporate Ledger: High-trust bordered banking/finance statement header --}}
                    <tr>
                        <td style="background:#f8fafc;padding:20px 32px;border-bottom:3px solid {{ $primary }};">
                            <table width="100%" cellspacing="0" cellpadding="0">
                                <tr>
                                    <td>
                                        <div style="font-size:17px;font-weight:800;color:{{ $primary }};">{{ $orgName }}</div>
                                        <div style="font-size:11px;color:#64748b;margin-top:2px;">Official Payroll &amp; Tax Communication</div>
                                    </td>
                                    <td align="right">
                                        <div style="font-size:10px;font-weight:700;text-transform:uppercase;color:#64748b;letter-spacing:1px;">Ref Period</div>
                                        <div style="font-size:13px;font-weight:800;color:{{ $primary }};margin-top:2px;">{{ $periodLabel }}</div>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                @elseif($template === 'executive_dark')
                    {{-- Executive Dark: Sleek dark slate luxury header with subtle accent rule --}}
                    <tr>
                        <td style="background:#0f172a;padding:28px 36px;border-bottom:2px solid {{ $accent }};">
                            <table width="100%" cellspacing="0" cellpadding="0">
                                <tr>
                                    <td style="font-size:18px;font-weight:700;color:#ffffff;letter-spacing:0.6px;">{{ $orgName }}</td>
                                    <td align="right" style="font-size:11px;color:{{ $accent }};font-weight:700;text-transform:uppercase;letter-spacing:1.2px;">{{ $periodLabel }}</td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                @elseif($template === 'warm_friendly')
                    {{-- Warm Friendly: Editorial rounded card with soft tinted hero band --}}
                    <tr>
                        <td style="background:{{ $accent }}26;padding:30px 36px 24px;text-align:center;border-bottom:1px solid {{ $accent }}40;">
                            <div style="font-size:11px;font-weight:700;letter-spacing:2px;text-transform:uppercase;color:{{ $primary }};margin-bottom:6px;">{{ $orgName }}</div>
                            <div style="font-size:24px;font-weight:800;color:{{ $primary }};line-height:1.2;">{{ $subjectTitle }}</div>
                            <div style="font-size:12px;color:#64748b;margin-top:6px;">{{ $periodLabel }} · Confidential Payroll Summary</div>
                        </td>
                    </tr>

                @else {{-- compact_utility --}}
                    {{-- Compact Utility: Clean, high-density mobile-first bar --}}
                    <tr>
                        <td style="background:{{ $primary }};padding:13px 22px;border-bottom:3px solid {{ $accent }};">
                            <table width="100%" cellspacing="0" cellpadding="0">
                                <tr>
                                    <td style="font-size:14px;font-weight:800;color:#ffffff;">{{ $orgName }}</td>
                                    <td align="right" style="font-size:11px;color:#e2e8f0;">{{ $periodLabel }}</td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                @endif

                {{-- BODY CONTENT --}}
                <tr>
                    <td style="padding:{{ $pad }};font-size:{{ $template === 'compact_utility' ? '13px' : '14px' }};line-height:1.65;color:{{ $bodyText }};">
                        @if(! in_array($template, ['bold_banner', 'warm_friendly'], true))
                            <h1 style="margin:0 0 12px;font-size:{{ $template === 'compact_utility' ? '17px' : '22px' }};font-weight:800;color:{{ $template === 'executive_dark' ? '#ffffff' : $primary }};letter-spacing:-0.3px;">
                                {{ $subjectTitle }}
                            </h1>
                        @endif

                        @if($hasCustomBody)
                            {!! $bodyHtml !!}
                        @else
                            <p style="margin:0 0 14px;">Hello <strong style="color:{{ $template === 'executive_dark' ? '#ffffff' : '#0f172a' }};">{{ $employeeName }}</strong>,</p>
                            <p style="margin:0 0 18px;">Your official payslip for <strong>{{ $periodLabel }}</strong> is ready and attached to this email as a password-safe PDF document.</p>

                            {{-- 3-Column Visual Stat Grid (inspired by modern card/grid templates) --}}
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="margin:18px 0;border-collapse:separate;border-spacing:6px 0;">
                                <tr>
                                    <td width="33%" style="background:{{ $template === 'executive_dark' ? '#1e293b' : '#f8fafc' }};border:1px solid {{ $template === 'executive_dark' ? '#334155' : '#e2e8f0' }};border-radius:8px;padding:12px 10px;text-align:center;">
                                        <div style="font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:0.6px;color:{{ $mutedText }};">Gross Pay</div>
                                        <div style="font-size:13px;font-weight:800;color:{{ $template === 'executive_dark' ? '#ffffff' : '#0f172a' }};margin-top:4px;">{{ $grossLabel }}</div>
                                    </td>
                                    <td width="33%" style="background:{{ $template === 'executive_dark' ? '#1e293b' : '#f8fafc' }};border:1px solid {{ $template === 'executive_dark' ? '#334155' : '#e2e8f0' }};border-radius:8px;padding:12px 10px;text-align:center;">
                                        <div style="font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:0.6px;color:{{ $mutedText }};">Deductions</div>
                                        <div style="font-size:13px;font-weight:800;color:{{ $template === 'executive_dark' ? '#fca5a5' : '#be123c' }};margin-top:4px;">{{ $deductionsLabel }}</div>
                                    </td>
                                    <td width="34%" style="background:{{ $primary }};border-radius:8px;padding:12px 10px;text-align:center;">
                                        <div style="font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:0.6px;color:rgba(255,255,255,0.8);">Net Pay</div>
                                        <div style="font-size:14px;font-weight:800;color:#ffffff;margin-top:4px;">{{ $netPayLabel }}</div>
                                    </td>
                                </tr>
                            </table>
                        @endif
                    </td>
                </tr>

                {{-- LAYERED CALLOUT / CTA BAND (inspired by editorial dark-band inspiration) --}}
                @if(! $hasCustomBody)
                    <tr>
                        <td style="background:{{ $template === 'executive_dark' ? '#0f172a' : ($template === 'minimal_clean' ? '#f8fafc' : $primary) }};padding:{{ $template === 'compact_utility' ? '16px 22px' : '24px 36px' }};text-align:center;border-top:1px solid {{ $template === 'minimal_clean' ? '#e2e8f0' : 'transparent' }};">
                            <p style="margin:0 0 14px;font-size:12px;color:{{ $template === 'minimal_clean' ? '#475569' : '#e2e8f0' }};">
                                View your full payslip history, P9 tax certificates, and leave balances anytime.
                            </p>
                            <a href="{{ $ctaUrl }}"
                               style="display:inline-block;padding:11px 24px;border-radius:{{ $template === 'minimal_clean' ? '2px' : '8px' }};background:{{ $template === 'minimal_clean' ? $primary : $accent }};color:{{ $template === 'minimal_clean' ? $onPrimary : $onAccent }};font-size:13px;font-weight:800;text-decoration:none;letter-spacing:0.3px;">
                                {{ $ctaText }} &rarr;
                            </a>
                        </td>
                    </tr>
                @endif

                {{-- FOOTER BAND (Guide Element E) --}}
                <tr>
                    <td style="background:{{ $brand['show_zamsmart_footer'] ? '#05214f' : ($template === 'executive_dark' ? '#090d16' : '#f8fafc') }};padding:14px 28px;border-top:1px solid {{ $brand['show_zamsmart_footer'] ? 'rgba(255,255,255,0.12)' : '#e2e8f0' }};font-size:11px;color:{{ $brand['show_zamsmart_footer'] ? '#cbd5e1' : $mutedText }};text-align:center;">
                        <div style="font-weight:600;">{{ $footerLine }}</div>
                        @if($brand['show_zamsmart_footer'])
                            <div style="margin-top:3px;font-size:10px;color:#94a3b8;">This is an automated confidential payroll communication.</div>
                        @endif
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
</body>
</html>
