@php
    $green = '#15803d';
    $greenDark = '#166534';
    $ink = '#15241b';
    $muted = '#5d6b62';
    $line = '#e3eee7';
    $soft = '#f3faf5';
@endphp

<x-emails.layout preheader="Your Crescias administrator account is ready." title="Administrator invitation">
    <p style="margin:0 0 10px; font-size:11px; line-height:16px; font-weight:800; letter-spacing:0.12em; text-transform:uppercase; color:{{ $green }};">
        Administrator access
    </p>

    <p style="margin:0 0 18px; font-size:15px; line-height:24px; color:{{ $muted }};">
        Hello {{ $adminName }},
    </p>

    <h1 style="margin:0 0 14px; font-size:24px; line-height:32px; font-weight:800; letter-spacing:-0.02em; color:{{ $ink }};">
        Your admin account is ready
    </h1>

    <p style="margin:0 0 22px; font-size:15px; line-height:25px; color:{{ $muted }};">
        An administrator account has been created for you on Crescias. Use the details below for your first sign-in.
    </p>

    <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%"
        style="background:{{ $soft }}; border:1px solid {{ $line }}; border-radius:12px; margin:0 0 24px;">
        <tr>
            <td style="padding:18px 20px;">
                <p style="margin:0 0 12px; font-size:13px; line-height:20px; color:{{ $muted }};">
                    <span style="display:block; font-size:11px; font-weight:800; letter-spacing:0.08em; text-transform:uppercase; color:{{ $greenDark }};">Admin login</span>
                    <span style="display:block; margin-top:2px; font-size:14px; line-height:21px; color:{{ $ink }}; font-weight:600; word-break:break-word;">{{ $loginUrl }}</span>
                </p>
                <p style="margin:0 0 12px; font-size:13px; line-height:20px; color:{{ $muted }};">
                    <span style="display:block; font-size:11px; font-weight:800; letter-spacing:0.08em; text-transform:uppercase; color:{{ $greenDark }};">Email</span>
                    <span style="display:block; margin-top:2px; font-size:14px; line-height:21px; color:{{ $ink }}; font-weight:600; word-break:break-word;">{{ $adminEmail }}</span>
                </p>
                <p style="margin:0; font-size:13px; line-height:20px; color:{{ $muted }};">
                    <span style="display:block; font-size:11px; font-weight:800; letter-spacing:0.08em; text-transform:uppercase; color:{{ $greenDark }};">Temporary password</span>
                    <span style="display:block; margin-top:2px; font-size:15px; line-height:22px; color:{{ $ink }}; font-weight:800; font-family:Consolas, 'Courier New', monospace; word-break:break-all;">{{ $temporaryPassword }}</span>
                </p>
            </td>
        </tr>
    </table>

    <table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 24px;">
        <tr>
            <td align="center" style="border-radius:10px; background:{{ $green }};">
                <a href="{{ $loginUrl }}"
                    style="display:inline-block; padding:13px 26px; font-size:14px; line-height:20px; font-weight:700; color:#ffffff; text-decoration:none; border-radius:10px;">
                    Open the admin workspace
                </a>
            </td>
        </tr>
    </table>

    <p style="margin:0 0 8px; font-size:14px; line-height:23px; color:{{ $muted }};">First sign-in:</p>
    <ol style="margin:0 0 18px; padding-left:20px; font-size:14px; line-height:23px; color:{{ $muted }};">
        <li>Open the admin login URL and sign in with your email and temporary password.</li>
        <li>You will be asked to set a new password immediately — choose a strong, unique one.</li>
        <li>Do not share this email or your password with anyone.</li>
    </ol>

    <p style="margin:0 0 14px; font-size:14px; line-height:23px; color:{{ $muted }};">
        If you did not expect this account, please contact the primary administrator.
    </p>

    <p style="margin:22px 0 0; padding-top:20px; border-top:1px solid {{ $line }}; font-size:14px; line-height:22px; color:{{ $muted }};">
        Warm regards,<br>
        <span style="font-weight:700; color:{{ $ink }};">The Crescias Team</span>
    </p>
</x-emails.layout>
