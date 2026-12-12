@php
    $green = '#15803d';
    $greenDark = '#166534';
    $ink = '#15241b';
    $muted = '#5d6b62';
    $line = '#e3eee7';
    $soft = '#f3faf5';
@endphp

<x-emails.layout preheader="We received your Crescias educator application." title="Application received">
    <p style="margin:0 0 10px; font-size:11px; line-height:16px; font-weight:800; letter-spacing:0.12em; text-transform:uppercase; color:{{ $green }};">
        Educator application
    </p>

    <p style="margin:0 0 18px; font-size:15px; line-height:24px; color:{{ $muted }};">
        Hello {{ $application->name }},
    </p>

    <h1 style="margin:0 0 14px; font-size:24px; line-height:32px; font-weight:800; letter-spacing:-0.02em; color:{{ $ink }};">
        Thanks — we received your application
    </h1>

    <p style="margin:0 0 22px; font-size:15px; line-height:25px; color:{{ $muted }};">
        Thank you for applying to become an educator on <strong style="color:{{ $ink }};">Crescias</strong>.
        Our team is reviewing your details and will contact you as soon as a decision is made.
    </p>

    <p style="margin:0 0 22px; font-size:14px; line-height:23px; color:#92400e; background:#fffbeb; border:1px solid #fde68a; border-radius:10px; padding:12px 16px;">
        <strong>Applying does not grant access to the creator workspace.</strong> You will only be able to create and publish courses after your application has been reviewed and approved.
    </p>

    <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%"
        style="background:{{ $soft }}; border:1px solid {{ $line }}; border-radius:12px; margin:0 0 24px;">
        <tr>
            <td style="padding:18px 20px;">
                <p style="margin:0 0 12px; font-size:13px; line-height:20px; color:{{ $muted }};">
                    <span style="display:block; font-size:11px; font-weight:800; letter-spacing:0.08em; text-transform:uppercase; color:{{ $greenDark }};">Applicant</span>
                    <span style="display:block; margin-top:2px; font-size:14px; line-height:21px; color:{{ $ink }}; font-weight:600; word-break:break-word;">{{ $application->name }}</span>
                </p>
                <p style="margin:0; font-size:13px; line-height:20px; color:{{ $muted }};">
                    <span style="display:block; font-size:11px; font-weight:800; letter-spacing:0.08em; text-transform:uppercase; color:{{ $greenDark }};">Email</span>
                    <span style="display:block; margin-top:2px; font-size:14px; line-height:21px; color:{{ $ink }}; font-weight:600; word-break:break-word;">{{ $application->email }}</span>
                </p>
            </td>
        </tr>
    </table>

    <p style="margin:0 0 14px; font-size:14px; line-height:23px; color:{{ $muted }};">
        You do not need to do anything else right now. If we need more information, we will contact you at this email address.
    </p>

    <p style="margin:22px 0 0; padding-top:20px; border-top:1px solid {{ $line }}; font-size:14px; line-height:22px; color:{{ $muted }};">
        Warm regards,<br>
        <span style="font-weight:700; color:{{ $ink }};">The Crescias Team</span>
    </p>
</x-emails.layout>
