@php
    $green = '#15803d';
    $greenDark = '#166534';
    $ink = '#15241b';
    $muted = '#5d6b62';
    $line = '#e3eee7';
    $soft = '#f3faf5';
@endphp

<x-emails.layout preheader="An update on your Crescias educator application." title="Application update">
    <p style="margin:0 0 10px; font-size:11px; line-height:16px; font-weight:800; letter-spacing:0.12em; text-transform:uppercase; color:{{ $green }};">
        Educator application
    </p>

    <p style="margin:0 0 18px; font-size:15px; line-height:24px; color:{{ $muted }};">
        Hello {{ $application->name }},
    </p>

    <h1 style="margin:0 0 14px; font-size:24px; line-height:32px; font-weight:800; letter-spacing:-0.02em; color:{{ $ink }};">
        An update on your application
    </h1>

    <p style="margin:0 0 22px; font-size:15px; line-height:25px; color:{{ $muted }};">
        Thank you for your interest in teaching on Crescias. After review, we are unable to approve your educator application at this time.
    </p>

    @if ($application->admin_note)
        <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%"
            style="background:{{ $soft }}; border:1px solid {{ $line }}; border-radius:12px; margin:0 0 24px;">
            <tr>
                <td style="padding:18px 20px;">
                    <p style="margin:0 0 6px; font-size:11px; font-weight:800; letter-spacing:0.08em; text-transform:uppercase; color:{{ $greenDark }};">Feedback</p>
                    <p style="margin:0; font-size:14px; line-height:23px; color:{{ $ink }}; word-break:break-word;">{{ $application->admin_note }}</p>
                </td>
            </tr>
        </table>
    @endif

    <p style="margin:0 0 14px; font-size:14px; line-height:23px; color:{{ $muted }};">
        You are welcome to apply again in the future. If you believe this was a mistake, please contact our support team.
    </p>

    <p style="margin:0 0 22px; font-size:13px; line-height:20px;">
        <a href="{{ config('crescias.support_url', 'https://crescias.com/contact') }}" style="color:{{ $greenDark }}; text-decoration:underline; font-weight:600;">Contact Crescias support</a>
    </p>

    <p style="margin:22px 0 0; padding-top:20px; border-top:1px solid {{ $line }}; font-size:14px; line-height:22px; color:{{ $muted }};">
        Warm regards,<br>
        <span style="font-weight:700; color:{{ $ink }};">The Crescias Team</span>
    </p>
</x-emails.layout>
