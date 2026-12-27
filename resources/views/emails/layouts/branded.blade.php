@php
    $brand = $brand ?? \App\Support\CompanyBrand::for($company ?? null);
    $template = $template ?? $brand['email_template'];
    $primary = $brand['primary'];
    $accent = $brand['accent'];
    $pal = $brand['palette'] ?? \App\Support\CompanyBrand::palette($primary, $accent);
    $onPrimary = $pal['on_primary'];
    $onAccent = $pal['on_accent'];
    $orgName = ($company?->name) ?: 'ZamSmart Payroll';
    $subjectTitle = $heading ?? 'Your payslip is ready';
    $periodLabel = $periodLabel ?? 'December 2026';
    $employeeName = $employeeName ?? 'Chanda Mwale';
    $netPayLabel = $netPayLabel ?? 'ZMW 12,450.00';
    $grossLabel = $grossLabel ?? 'ZMW 16,200.00';
    $deductionsLabel = $deductionsLabel ?? 'ZMW 3,750.00';
    $ctaText = $ctaText ?? 'View payslip in portal';
    $ctaUrl = $ctaUrl ?? url('/portal');
    $hasCustomBody = isset($bodyHtml) && trim((string) $bodyHtml) !== '';
    $footerLine = $brand['show_zamsmart_footer']
        ? 'ZamSmart Payroll · '.$brand['slogan']
        : ($brand['footer_text'] ?: $orgName);

    $outerBg = match($template) {
        'minimal_clean' => '#ffffff',
        'executive_dark' => '#111317',
        'warm_friendly' => '#f7f5f2',
        default => '#f4f5f7',
    };
    $cardBg = $template === 'executive_dark' ? '#1a1d24' : '#ffffff';
    $textColor = $template === 'executive_dark' ? '#e5e7eb' : '#374151';
    $headingColor = $template === 'executive_dark' ? '#f9fafb' : '#111827';
    $mutedColor = $template === 'executive_dark' ? '#9ca3af' : '#6b7280';
    $ruleColor = $template === 'executive_dark' ? '#2c313c' : '#e5e7eb';
    $maxWidth = $template === 'compact_utility' ? '520px' : '580px';
    $padX = $template === 'compact_utility' ? '24px' : '40px';
    $padY = $template === 'compact_utility' ? '24px' : '36px';
    $btnRadius = match($template) {
        'corporate_ledger', 'minimal_clean' => '4px',
        'warm_friendly' => '8px',
        default => '6px',
    };
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $subjectTitle }}</title>
</head>
<body style="margin:0;padding:0;background:{{ $outerBg }};font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;-webkit-font-smoothing:antialiased;color:{{ $textColor }};">
<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background:{{ $outerBg }};padding:{{ $template === 'minimal_clean' ? '24px 16px' : '36px 16px' }};">
    <tr>
        <td align="center">
            <table role="presentation" width="100%" cellspacing="0" cellpadding="0"
                   style="max-width:{{ $maxWidth }};background:{{ $cardBg }};border:{{ $template === 'minimal_clean' ? 'none' : '1px solid '.$ruleColor }};border-radius:{{ $template === 'minimal_clean' || $template === 'corporate_ledger' ? '2px' : '8px' }};overflow:hidden;{{ $template === 'modern_split' ? 'border-left:4px solid '.$primary.';' : '' }}">

                {{-- 1. Classic Navy: quiet solid header bar --}}
                @if($template === 'classic_navy')
                    <tr>
                        <td style="background:{{ $primary }};padding:20px {{ $padX }};">
                            <span style="font-size:15px;font-weight:700;color:{{ $onPrimary }};letter-spacing:-0.1px;">{{ $orgName }}</span>
                        </td>
                    </tr>

                {{-- 2. Minimal Clean: pure white editorial letterhead (Stripe / Linear style) --}}
                @elseif($template === 'minimal_clean')
                    <tr>
                        <td style="padding:20px {{ $padX }} 18px;border-bottom:1px solid {{ $ruleColor }};">
                            <table width="100%" cellspacing="0" cellpadding="0">
                                <tr>
                                    <td style="font-size:14px;font-weight:700;color:{{ $primary }};">{{ $orgName }}</td>
                                    <td align="right" style="font-size:12px;color:{{ $mutedColor }};">{{ $periodLabel }}</td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                {{-- 3. Modern Split: left accent rule + clean white header --}}
                @elseif($template === 'modern_split')
                    <tr>
                        <td style="padding:26px {{ $padX }} 0;">
                            <div style="font-size:13px;font-weight:700;color:{{ $primary }};">{{ $orgName }}</div>
                        </td>
                    </tr>

                {{-- 4. Bold Banner: restrained solid primary block, no gradients --}}
                @elseif($template === 'bold_banner')
                    <tr>
                        <td style="background:{{ $primary }};padding:28px {{ $padX }};">
                            <div style="font-size:12px;font-weight:600;color:{{ $onPrimary }};opacity:0.8;margin-bottom:6px;">{{ $orgName }} · {{ $periodLabel }}</div>
                            <div style="font-size:21px;font-weight:700;color:{{ $onPrimary }};line-height:1.3;">{{ $subjectTitle }}</div>
                        </td>
                    </tr>

                {{-- 5. Corporate Ledger: classic banking letterhead --}}
                @elseif($template === 'corporate_ledger')
                    <tr>
                        <td style="padding:22px {{ $padX }};border-bottom:2px solid {{ $primary }};">
                            <table width="100%" cellspacing="0" cellpadding="0">
                                <tr>
                                    <td style="font-size:16px;font-weight:700;color:{{ $primary }};">{{ $orgName }}</td>
                                    <td align="right" style="font-size:11px;color:{{ $mutedColor }};text-transform:uppercase;letter-spacing:0.6px;">Payroll Statement</td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                {{-- 6. Executive Dark: understated matte charcoal --}}
                @elseif($template === 'executive_dark')
                    <tr>
                        <td style="padding:24px {{ $padX }} 18px;border-bottom:1px solid {{ $ruleColor }};">
                            <table width="100%" cellspacing="0" cellpadding="0">
                                <tr>
                                    <td style="font-size:14px;font-weight:700;color:#f9fafb;">{{ $orgName }}</td>
                                    <td align="right" style="font-size:12px;color:{{ $accent }};">{{ $periodLabel }}</td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                {{-- 7. Warm Friendly: calm neutral card with thin accent bar --}}
                @elseif($template === 'warm_friendly')
                    <tr>
                        <td style="border-top:3px solid {{ $accent }};padding:24px {{ $padX }} 0;">
                            <div style="font-size:14px;font-weight:700;color:{{ $headingColor }};">{{ $orgName }}</div>
                        </td>
                    </tr>

                {{-- 8. Compact Utility: tight clean mobile-first memo --}}
                @else
                    <tr>
                        <td style="padding:16px {{ $padX }};border-bottom:1px solid {{ $ruleColor }};background:#fafafa;">
                            <span style="font-size:13px;font-weight:700;color:{{ $primary }};">{{ $orgName }}</span>
                            <span style="font-size:12px;color:{{ $mutedColor }};"> &nbsp;·&nbsp; {{ $periodLabel }}</span>
                        </td>
                    </tr>
                @endif

                {{-- BODY --}}
                <tr>
                    <td style="padding:{{ $padY }} {{ $padX }};font-size:{{ $template === 'compact_utility' ? '13px' : '14px' }};line-height:1.65;color:{{ $textColor }};">
                        @if($template !== 'bold_banner')
                            <h1 style="margin:0 0 18px;font-size:{{ $template === 'compact_utility' ? '17px' : '20px' }};font-weight:700;color:{{ $headingColor }};letter-spacing:-0.2px;line-height:1.3;">
                                {{ $subjectTitle }}
                            </h1>
                        @endif

                        @if($hasCustomBody)
                            {!! $bodyHtml !!}
                        @else
                            <p style="margin:0 0 14px;">Hi {{ $employeeName }},</p>
                            <p style="margin:0 0 22px;">Your payslip for <strong>{{ $periodLabel }}</strong> is ready and attached to this email as a PDF.</p>

                            {{-- Calm, clean tabular summary (real payroll email style) --}}
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="border-top:1px solid {{ $ruleColor }};border-bottom:1px solid {{ $ruleColor }};margin:0 0 24px;">
                                <tr>
                                    <td style="padding:10px 0;font-size:13px;color:{{ $mutedColor }};border-bottom:1px solid {{ $ruleColor }};">Gross pay</td>
                                    <td align="right" style="padding:10px 0;font-size:13px;color:{{ $headingColor }};font-variant-numeric:tabular-nums;border-bottom:1px solid {{ $ruleColor }};">{{ $grossLabel }}</td>
                                </tr>
                                <tr>
                                    <td style="padding:10px 0;font-size:13px;color:{{ $mutedColor }};border-bottom:1px solid {{ $ruleColor }};">Deductions</td>
                                    <td align="right" style="padding:10px 0;font-size:13px;color:{{ $headingColor }};font-variant-numeric:tabular-nums;border-bottom:1px solid {{ $ruleColor }};">{{ $deductionsLabel }}</td>
                                </tr>
                                <tr>
                                    <td style="padding:12px 0;font-size:14px;font-weight:700;color:{{ $headingColor }};">Net pay</td>
                                    <td align="right" style="padding:12px 0;font-size:15px;font-weight:700;color:{{ $template === 'executive_dark' ? $accent : $primary }};font-variant-numeric:tabular-nums;">{{ $netPayLabel }}</td>
                                </tr>
                            </table>

                            <p style="margin:0 0 22px;">
                                <a href="{{ $ctaUrl }}"
                                   style="display:inline-block;padding:10px 20px;background:{{ $template === 'executive_dark' ? $accent : $primary }};color:{{ $template === 'executive_dark' ? $onAccent : $onPrimary }};font-size:13px;font-weight:600;text-decoration:none;border-radius:{{ $btnRadius }};">
                                    {{ $ctaText }}
                                </a>
                            </p>

                            <p style="margin:0;font-size:12px;color:{{ $mutedColor }};line-height:1.5;">
                                If you have any questions about this payslip, please reply directly to this email{{ !empty($brand['support_email']) ? ' or contact '.$brand['support_email'] : '' }}.
                            </p>
                        @endif
                    </td>
                </tr>

                {{-- QUIET FOOTER --}}
                <tr>
                    <td style="padding:16px {{ $padX }};border-top:1px solid {{ $ruleColor }};background:{{ $brand['show_zamsmart_footer'] ? '#05214f' : ($template === 'executive_dark' ? '#14171d' : '#fafafa') }};font-size:11px;color:{{ $brand['show_zamsmart_footer'] ? '#cbd5e1' : $mutedColor }};">
                        <table width="100%" cellspacing="0" cellpadding="0">
                            <tr>
                                <td style="font-weight:600;">{{ $footerLine }}</td>
                                @if($brand['show_zamsmart_footer'])
                                    <td align="right" style="color:#94a3b8;font-size:10px;">Confidential</td>
                                @endif
                            </tr>
                        </table>
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
</body>
</html>
