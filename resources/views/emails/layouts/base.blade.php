{{--
    Shared HTML email layout (ZamSmart navy / light-blue theme).
    Email clients ignore external CSS, so styles are inline and layout is table-based.

    Sections: preheader, eyebrow, title, subtitle, content
    Optional variable: $company (CompanyProfile)
--}}
@php
    $navy = '#05214f';
    $navyMid = '#0a3d8f';
    $accent = '#4aa8ff';
    $font = "'Titillium Web', 'Segoe UI', Helvetica, Arial, sans-serif";
    $companyName = isset($company) && $company ? $company->name : null;
@endphp
<!DOCTYPE html>
<html lang="en" xmlns="http://www.w3.org/1999/xhtml">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="x-apple-disable-message-reformatting">
    <meta name="color-scheme" content="light">
    <meta name="supported-color-schemes" content="light">
    <title>@yield('title', 'ZamSmart Payroll')</title>
    <link href="https://fonts.googleapis.com/css2?family=Titillium+Web:wght@300;400;600;700&display=swap" rel="stylesheet">
    <style>
        body { margin: 0; padding: 0; width: 100% !important; -webkit-text-size-adjust: 100%; }
        table { border-collapse: collapse; }
        img { border: 0; line-height: 100%; outline: none; text-decoration: none; }
        a { color: {{ $accent }}; }
        @media only screen and (max-width: 620px) {
            .container { width: 100% !important; }
            .px { padding-left: 24px !important; padding-right: 24px !important; }
            .hero-title { font-size: 30px !important; }
            .hero-sub { font-size: 24px !important; }
            .stack { display: block !important; width: 100% !important; }
        }
    </style>
</head>
<body style="margin:0; padding:0; background-color:#eef2f7;">
    {{-- Preheader: the preview line shown next to the subject in the inbox --}}
    <div style="display:none; max-height:0; overflow:hidden; mso-hide:all; font-size:1px; line-height:1px; color:#eef2f7; opacity:0;">
        @yield('preheader')&nbsp;&zwnj;&nbsp;&zwnj;&nbsp;&zwnj;&nbsp;&zwnj;&nbsp;&zwnj;&nbsp;&zwnj;&nbsp;&zwnj;&nbsp;&zwnj;
    </div>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" bgcolor="#eef2f7" style="background-color:#eef2f7;">
        <tr>
            <td align="center" style="padding:32px 12px;">
                <table role="presentation" class="container" width="600" cellpadding="0" cellspacing="0" border="0" style="width:600px; max-width:600px;">

                    {{-- Brand bar --}}
                    <tr>
                        <td class="px" bgcolor="{{ $navy }}" style="background-color:{{ $navy }}; padding:22px 40px;">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                                <tr>
                                    <td style="font-family:{{ $font }}; font-size:18px; font-weight:700; color:#ffffff; letter-spacing:-0.2px;">
                                        <span style="display:inline-block; width:16px; height:16px; background-color:{{ $accent }}; vertical-align:-2px; margin-right:10px;"></span>ZamSmart <span style="color:{{ $accent }}; font-weight:600;">Payroll</span>
                                    </td>
                                    @if($companyName)
                                        <td align="right" style="font-family:{{ $font }}; font-size:13px; color:#9fb3d1;">
                                            {{ $companyName }}
                                        </td>
                                    @endif
                                </tr>
                            </table>
                        </td>
                    </tr>

                    {{-- Hero band --}}
                    <tr>
                        <td class="px" bgcolor="{{ $navyMid }}" style="background-color:{{ $navyMid }}; background-image:linear-gradient(135deg, {{ $navy }} 0%, {{ $navyMid }} 60%, #1a5fc4 100%); padding:40px 40px 36px 40px;">
                            @hasSection('eyebrow')
                                <p style="margin:0 0 14px 0; font-family:{{ $font }}; font-size:12px; font-weight:600; letter-spacing:2px; text-transform:uppercase; color:{{ $accent }};">
                                    <span style="display:inline-block; width:8px; height:8px; background-color:{{ $accent }}; margin-right:8px; vertical-align:1px;"></span>@yield('eyebrow')
                                </p>
                            @endif
                            <h1 class="hero-title" style="margin:0; font-family:{{ $font }}; font-size:36px; line-height:1.1; font-weight:700; color:#ffffff;">@yield('title')</h1>
                            @hasSection('subtitle')
                                <p class="hero-sub" style="margin:4px 0 0 0; font-family:{{ $font }}; font-size:28px; line-height:1.2; font-weight:300; color:{{ $accent }};">@yield('subtitle')</p>
                            @endif
                        </td>
                    </tr>
                    {{-- Light-blue edge, echoing the angled panel on the website --}}
                    <tr>
                        <td height="4" bgcolor="{{ $accent }}" style="background-color:{{ $accent }}; background-image:linear-gradient(90deg, {{ $accent }} 0%, #7cc0ff 50%, {{ $accent }} 100%); font-size:0; line-height:0;">&nbsp;</td>
                    </tr>

                    {{-- Body --}}
                    <tr>
                        <td class="px" bgcolor="#ffffff" style="background-color:#ffffff; padding:36px 40px 40px 40px; font-family:{{ $font }}; font-size:16px; line-height:1.6; color:#334155;">
                            @yield('content')
                        </td>
                    </tr>

                    {{-- Footer --}}
                    <tr>
                        <td class="px" bgcolor="{{ $navy }}" style="background-color:{{ $navy }}; padding:28px 40px; font-family:{{ $font }}; font-size:13px; line-height:1.6; color:#9fb3d1;">
                            <p style="margin:0 0 6px 0; color:#ffffff; font-weight:600;">
                                <span style="display:inline-block; width:10px; height:10px; background-color:{{ $accent }}; margin-right:8px;"></span>ZamSmart <span style="color:{{ $accent }};">Payroll</span>
                            </p>
                            @if($companyName)
                                <p style="margin:0;">Sent on behalf of {{ $companyName }}@if(isset($company) && $company->email) · Questions? Reply to this email or write to <a href="mailto:{{ $company->email }}" style="color:{{ $accent }}; text-decoration:none;">{{ $company->email }}</a>@endif.</p>
                            @endif
                            @hasSection('footer-note')
                                <p style="margin:8px 0 0 0;">@yield('footer-note')</p>
                            @endif
                            <p style="margin:12px 0 0 0; font-size:11px; color:#6f86ab;">ZRA PAYE · NAPSA · NHIMA · Employment Code Act No. 3 of 2019</p>
                        </td>
                    </tr>

                </table>
            </td>
        </tr>
    </table>
</body>
</html>
