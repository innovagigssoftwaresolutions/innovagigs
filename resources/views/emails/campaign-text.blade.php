Hello {{ $recipientName }},

@if (filled($campaign->heading))
{{ $campaign->heading }}

@endif
{{ \App\Support\CampaignHtml::toPlainText($campaign->message) }}

@if ($campaign->button_url && \App\Support\CampaignHtml::sanitizeHref($campaign->button_url))
{{ $campaign->button_text ?: 'Learn more' }}: {{ $campaign->button_url }}
@endif

Unsubscribe: {{ ($previewMode ?? false) ? '#unsubscribe-preview' : URL::signedRoute('email.unsubscribe', ['user' => $recipientUserId]) }}

Warm regards,
The Crescias Team
