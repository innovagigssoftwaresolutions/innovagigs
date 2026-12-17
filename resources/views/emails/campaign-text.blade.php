Hello {{ $recipientName }},

{{ $campaign->heading }}

{{ $campaign->message }}

@if ($campaign->button_url)
{{ $campaign->button_text ?: 'Learn more' }}: {{ $campaign->button_url }}
@endif

Unsubscribe: {{ URL::signedRoute('email.unsubscribe', ['user' => $recipientUserId]) }}

Warm regards,
The Crescias Team
