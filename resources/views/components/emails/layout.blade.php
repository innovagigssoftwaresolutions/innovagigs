@props([
    'preheader' => '',
    'title' => null,
    'logoUrl' => null,
])

@php
    $siteName = config('crescias.site_name', 'Crescias');
    $siteUrl = config('crescias.site_url', 'https://crescias.com');
    $logoUrl = $logoUrl ?: config('crescias.logo_url', 'https://crescias.com/assets/logos/logo-dark.png');
    $supportUrl = config('crescias.support_url', 'https://crescias.com/contact');
    $companyDescription = config('crescias.company_description');
    $social = config('crescias.social', []);
    $year = date('Y');
    $green = '#15803d';
    $greenDark = '#166534';
    $ink = '#15241b';
    $muted = '#5d6b62';
    $line = '#e3eee7';
    $soft = '#f3faf5';
@endphp
<!DOCTYPE html>
<html lang="en" xmlns="http://www.w3.org/1999/xhtml">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="x-apple-disable-message-reformatting">
    <title>{{ $title ?: $siteName }}</title>
    <!--[if mso]>
    <style type="text/css">
        body, table, td, a { font-family: Arial, Helvetica, sans-serif !important; }
    </style>
    <![endif]-->
</head>
<body style="margin:0; padding:0; width:100%; background:#ffffff; color:{{ $ink }}; font-family:'Inter', 'Segoe UI', Arial, Helvetica, sans-serif; -webkit-text-size-adjust:100%; -ms-text-size-adjust:100%;">
    <div style="display:none; font-size:1px; line-height:1px; color:#ffffff; max-height:0; max-width:0; opacity:0; overflow:hidden;">
        {{ $preheader }}
    </div>

    <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="background:#ffffff;">
        <tr>
            <td align="center" style="padding:28px 12px 44px;">
                <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="max-width:620px; width:100%;">

                    {{-- Header --}}
                    <tr>
                        <td style="padding:4px 8px 18px; border-bottom:1px solid {{ $line }};">
                            <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%">
                                <tr>
                                    <td align="left" style="vertical-align:middle;">
                                        <a href="{{ $siteUrl }}" style="text-decoration:none; display:inline-block;" aria-label="{{ $siteName }}">
                                            <img src="{{ $logoUrl }}" alt="{{ $siteName }}" width="160" height="36" style="display:block; width:160px; max-width:160px; height:auto; border:0; outline:none; text-decoration:none;">
                                        </a>
                                    </td>
                                    <td align="right" style="vertical-align:middle; font-size:12px; line-height:18px; color:{{ $muted }};">
                                        Learning, made practical
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    {{-- Main card --}}
                    <tr>
                        <td style="padding:26px 0 0;">
                            <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%"
                                style="background:#ffffff; border:1px solid {{ $line }}; border-radius:16px;">
                                <tr>
                                    <td style="padding:34px 32px 32px;">
                                        {{ $slot }}
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    {{-- Footer --}}
                    <tr>
                        <td style="padding:26px 0 0;">
                            <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%"
                                style="background:{{ $soft }}; border:1px solid {{ $line }}; border-radius:16px;">
                                <tr>
                                    <td style="padding:28px 30px;">
                                        <p style="margin:0 0 8px; font-size:15px; font-weight:700; color:{{ $ink }};">{{ $siteName }}</p>
                                        <p style="margin:0 0 18px; font-size:13px; line-height:21px; color:{{ $muted }};">
                                            {{ $companyDescription }}
                                        </p>

                                        <p style="margin:0 0 14px; font-size:13px; line-height:21px; color:{{ $muted }};">
                                            <a href="{{ $siteUrl }}" style="color:{{ $greenDark }}; text-decoration:none; font-weight:600;">{{ parse_url($siteUrl, PHP_URL_HOST) ?: $siteUrl }}</a>
                                            &nbsp;&nbsp;|&nbsp;&nbsp;
                                            <a href="{{ $supportUrl }}" style="color:{{ $greenDark }}; text-decoration:none; font-weight:600;">Contact &amp; support</a>
                                        </p>

                                        <p style="margin:0 0 18px; font-size:12px; line-height:20px; color:{{ $muted }};">
                                            Follow Crescias:
                                            <a href="{{ $social['x'] ?? '#' }}" style="color:{{ $greenDark }}; text-decoration:none; font-weight:700;">X</a>
                                            &nbsp;·&nbsp;
                                            <a href="{{ $social['linkedin'] ?? '#' }}" style="color:{{ $greenDark }}; text-decoration:none; font-weight:700;">LinkedIn</a>
                                            &nbsp;·&nbsp;
                                            <a href="{{ $social['instagram'] ?? '#' }}" style="color:{{ $greenDark }}; text-decoration:none; font-weight:700;">Instagram</a>
                                        </p>

                                        <p style="margin:0; padding-top:16px; border-top:1px solid {{ $line }}; font-size:12px; line-height:19px; color:{{ $muted }};">
                                            &copy; {{ $year }} {{ $siteName }}. All rights reserved.
                                        </p>
                                    </td>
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
