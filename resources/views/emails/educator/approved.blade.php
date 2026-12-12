@php
    $green = '#15803d';
    $greenDark = '#166534';
    $ink = '#15241b';
    $muted = '#5d6b62';
    $line = '#e3eee7';
    $soft = '#f3faf5';
    $loginUrl = route('creator.login');
@endphp

<x-emails.layout preheader="Your Crescias educator application has been approved." title="Application approved">
    <p style="margin:0 0 10px; font-size:11px; line-height:16px; font-weight:800; letter-spacing:0.12em; text-transform:uppercase; color:{{ $green }};">
        Educator application
    </p>

    <p style="margin:0 0 18px; font-size:15px; line-height:24px; color:{{ $muted }};">
        Hello {{ $application->name }},
    </p>

    <h1 style="margin:0 0 14px; font-size:24px; line-height:32px; font-weight:800; letter-spacing:-0.02em; color:{{ $ink }};">
        Your application has been approved
    </h1>

    <p style="margin:0 0 22px; font-size:15px; line-height:25px; color:{{ $muted }};">
        Welcome to the Crescias educator community. Your creator workspace is ready. Sign in, then confirm your email address from your dashboard to unlock course publishing.
    </p>

    <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%"
        style="background:{{ $soft }}; border:1px solid {{ $line }}; border-radius:12px; margin:0 0 24px;">
        <tr>
            <td style="padding:18px 20px;">
                <p style="margin:0 0 12px; font-size:13px; line-height:20px; color:{{ $muted }};">
                    <span style="display:block; font-size:11px; font-weight:800; letter-spacing:0.08em; text-transform:uppercase; color:{{ $greenDark }};">Creator login</span>
                    <span style="display:block; margin-top:2px; font-size:14px; line-height:21px; color:{{ $ink }}; font-weight:600; word-break:break-word;">{{ $loginUrl }}</span>
                </p>
                <p style="margin:0 0 12px; font-size:13px; line-height:20px; color:{{ $muted }};">
                    <span style="display:block; font-size:11px; font-weight:800; letter-spacing:0.08em; text-transform:uppercase; color:{{ $greenDark }};">Email</span>
                    <span style="display:block; margin-top:2px; font-size:14px; line-height:21px; color:{{ $ink }}; font-weight:600; word-break:break-word;">{{ $application->email }}</span>
                </p>
                @if ($usedExistingPassword)
                    <p style="margin:0; font-size:13px; line-height:20px; color:{{ $muted }};">
                        <span style="display:block; font-size:11px; font-weight:800; letter-spacing:0.08em; text-transform:uppercase; color:{{ $greenDark }};">Password</span>
                        <span style="display:block; margin-top:2px; font-size:14px; line-height:21px; color:{{ $ink }}; font-weight:600;">Use the password you already use for this Crescias account. It has not been changed.</span>
                    </p>
                @else
                    <p style="margin:0; font-size:13px; line-height:20px; color:{{ $muted }};">
                        <span style="display:block; font-size:11px; font-weight:800; letter-spacing:0.08em; text-transform:uppercase; color:{{ $greenDark }};">Temporary password</span>
                        <span style="display:block; margin-top:2px; font-size:15px; line-height:22px; color:{{ $ink }}; font-weight:800; font-family:Consolas, 'Courier New', monospace; word-break:break-all;">{{ $temporaryPassword }}</span>
                    </p>
                @endif
            </td>
        </tr>
    </table>

    <table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 24px;">
        <tr>
            <td align="center" style="border-radius:10px; background:{{ $green }};">
                <a href="{{ $loginUrl }}"
                    style="display:inline-block; padding:13px 26px; font-size:14px; line-height:20px; font-weight:700; color:#ffffff; text-decoration:none; border-radius:10px;">
                    Sign in to your creator dashboard
                </a>
            </td>
        </tr>
    </table>

    @if ($usedExistingPassword)
        <p style="margin:0 0 14px; font-size:14px; line-height:23px; color:{{ $muted }};">
            You can update your password at any time from your creator account settings after signing in.
        </p>
    @else
        <p style="margin:0 0 14px; font-size:14px; line-height:23px; color:#92400e; background:#fffbeb; border:1px solid #fde68a; border-radius:10px; padding:12px 16px;">
            <strong>Please change your password after your first sign-in.</strong> This temporary password is for your first sign-in only.
        </p>
    @endif

    <p style="margin:22px 0 0; padding-top:20px; border-top:1px solid {{ $line }}; font-size:14px; line-height:22px; color:{{ $muted }};">
        Warm regards,<br>
        <span style="font-weight:700; color:{{ $ink }};">The Crescias Team</span>
    </p>
</x-emails.layout>
