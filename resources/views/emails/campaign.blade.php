@php
    $ctaUrl = $campaign->button_url && filter_var($campaign->button_url, FILTER_VALIDATE_URL) ? $campaign->button_url : null;
@endphp
<x-emails.layout :preheader="\Illuminate\Support\Str::limit(strip_tags($campaign->message), 120)" :title="$campaign->subject">
    <p style="margin:0 0 18px;font-size:15px;line-height:24px;color:#5d6b62;">Hello {{ $recipientName }},</p>
    <h1 style="margin:0 0 14px;font-size:24px;line-height:32px;font-weight:800;color:#15241b;">{{ $campaign->heading }}</h1>
    <div style="margin:0 0 22px;font-size:15px;line-height:25px;color:#5d6b62;">{!! nl2br(e($campaign->message)) !!}</div>
    @if ($ctaUrl)
        <table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 24px;">
            <tr><td style="border-radius:10px;background:#15803d;">
                <a href="{{ $ctaUrl }}" style="display:inline-block;padding:13px 26px;font-size:14px;font-weight:700;color:#fff;text-decoration:none;">{{ $campaign->button_text ?: 'Learn more' }}</a>
            </td></tr>
        </table>
    @endif
    <p style="margin:22px 0 0;padding-top:20px;border-top:1px solid #e3eee7;font-size:13px;line-height:22px;color:#5d6b62;">
        You received this promotional email from Crescias. If you no longer wish to receive updates, use the unsubscribe link below.
    </p>
    <p style="margin:8px 0 0;font-size:12px;"><a href="{{ URL::signedRoute('email.unsubscribe', ['user' => $recipientUserId]) }}" style="color:#166534;">Unsubscribe</a></p>
    <p style="margin:22px 0 0;font-size:14px;line-height:22px;color:#5d6b62;">Warm regards,<br><strong style="color:#15241b;">The Crescias Team</strong></p>
</x-emails.layout>
