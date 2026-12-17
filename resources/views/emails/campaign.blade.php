@php
    $ctaUrl = \App\Support\CampaignHtml::sanitizeHref($campaign->button_url ?? null);
    $previewMode = $previewMode ?? false;
    $previewLogoUrl = $previewLogoUrl ?? null;
    $unsubscribeUrl = $previewMode
        ? '#unsubscribe-preview'
        : URL::signedRoute('email.unsubscribe', ['user' => $recipientUserId]);
@endphp
<x-emails.layout
    :preheader="\Illuminate\Support\Str::limit(\App\Support\CampaignHtml::toPlainText($campaign->message), 120)"
    :title="$campaign->subject"
    :logo-url="$previewLogoUrl"
>
    <p style="margin:0 0 18px;font-size:15px;line-height:24px;color:#5d6b62;">Hello {{ $recipientName }},</p>
    @if (filled($campaign->heading))
        <h1 style="margin:0 0 16px;font-size:24px;line-height:32px;font-weight:800;color:#15241b;">{{ $campaign->heading }}</h1>
    @endif
    <div style="margin:0 0 22px;font-size:15px;line-height:25px;color:#3d4c42;">{!! \App\Support\CampaignHtml::toEmailHtml($campaign->message) !!}</div>
    @if ($ctaUrl)
        <table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 24px;">
            <tr><td style="border-radius:10px;background:#15803d;">
                <a href="{{ $ctaUrl }}" target="_blank" rel="noopener noreferrer" style="display:inline-block;padding:13px 26px;font-size:14px;font-weight:700;color:#ffffff;text-decoration:none;">{{ $campaign->button_text ?: 'Learn more' }}</a>
            </td></tr>
        </table>
    @endif
    <p style="margin:22px 0 0;padding-top:20px;border-top:1px solid #e3eee7;font-size:13px;line-height:22px;color:#5d6b62;">
        You received this promotional email from Crescias. If you no longer wish to receive updates, use the unsubscribe link below.
    </p>
    <p style="margin:8px 0 0;font-size:12px;"><a href="{{ $unsubscribeUrl }}" style="color:#166534;">Unsubscribe</a></p>
    <p style="margin:22px 0 0;font-size:14px;line-height:22px;color:#5d6b62;">Warm regards,<br><strong style="color:#15241b;">The Crescias Team</strong></p>
</x-emails.layout>
