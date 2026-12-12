@php
    $ctaUrl = $actionUrl && filter_var($actionUrl, FILTER_VALIDATE_URL) ? $actionUrl : null;
    $ctaLabel = $actionText ?: 'Open Crescias';
    $green = '#15803d';
    $greenDark = '#166534';
    $ink = '#15241b';
    $muted = '#5d6b62';
    $line = '#e3eee7';
    $soft = '#f3faf5';
@endphp

<x-emails.layout :preheader="$preheader ?: \Illuminate\Support\Str::limit(strip_tags($intro), 120)" :title="$mailSubject">
    @if ($eyebrow)
        <p style="margin:0 0 10px; font-size:11px; line-height:16px; font-weight:800; letter-spacing:0.12em; text-transform:uppercase; color:{{ $green }};">
            {{ $eyebrow }}
        </p>
    @endif

    <p style="margin:0 0 18px; font-size:15px; line-height:24px; color:{{ $muted }};">
        Hello {{ $recipientName }},
    </p>

    <h1 style="margin:0 0 14px; font-size:24px; line-height:32px; font-weight:800; letter-spacing:-0.02em; color:{{ $ink }};">
        {{ $heading }}
    </h1>

    <p style="margin:0 0 22px; font-size:15px; line-height:25px; color:{{ $muted }};">
        {{ $intro }}
    </p>

    @if (! empty($details))
        <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%"
            style="background:{{ $soft }}; border:1px solid {{ $line }}; border-radius:12px; margin:0 0 24px;">
            <tr>
                <td style="padding:18px 20px;">
                    @foreach ($details as $label => $value)
                        <p style="margin:{{ $loop->first ? '0' : '12px' }} 0 0; font-size:13px; line-height:20px; color:{{ $muted }};">
                            <span style="display:block; font-size:11px; font-weight:800; letter-spacing:0.08em; text-transform:uppercase; color:{{ $greenDark }};">{{ $label }}</span>
                            <span style="display:block; margin-top:2px; font-size:14px; line-height:21px; color:{{ $ink }}; font-weight:600; word-break:break-word;">{{ $value }}</span>
                        </p>
                    @endforeach
                </td>
            </tr>
        </table>
    @endif

    @if ($ctaUrl)
        <table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 24px;">
            <tr>
                <td align="center" style="border-radius:10px; background:{{ $green }};">
                    <a href="{{ $ctaUrl }}"
                        style="display:inline-block; padding:13px 26px; font-size:14px; line-height:20px; font-weight:700; color:#ffffff; text-decoration:none; border-radius:10px;">
                        {{ $ctaLabel }}
                    </a>
                </td>
            </tr>
        </table>
        <p style="margin:-12px 0 22px; font-size:12px; line-height:19px; color:{{ $muted }}; word-break:break-all;">
            If the button does not work, copy this link into your browser:<br>
            <a href="{{ $ctaUrl }}" style="color:{{ $greenDark }}; text-decoration:underline;">{{ $ctaUrl }}</a>
        </p>
    @endif

    @foreach ($outro as $lineText)
        <p style="margin:0 0 14px; font-size:14px; line-height:23px; color:{{ $muted }};">
            {{ $lineText }}
        </p>
    @endforeach

    <p style="margin:22px 0 0; padding-top:20px; border-top:1px solid {{ $line }}; font-size:14px; line-height:22px; color:{{ $muted }};">
        Warm regards,<br>
        <span style="font-weight:700; color:{{ $ink }};">The Crescias Team</span>
    </p>
</x-emails.layout>
