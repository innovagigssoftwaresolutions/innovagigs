@php
    $siteUrl = config('crescias.site_url', 'https://crescias.com');
    $supportUrl = config('crescias.support_url', 'https://crescias.com/contact');
    $companyDescription = config('crescias.company_description');
    $social = config('crescias.social', []);
@endphp
Hello {{ $recipientName }},

@if ($eyebrow){{ strtoupper($eyebrow) }}

@endif
{{ $heading }}

{{ $intro }}

@if (! empty($details))
@foreach ($details as $label => $value)
{{ strtoupper($label) }}: {{ $value }}
@endforeach

@endif
@if ($actionUrl)
{{ $actionText ?: 'Open Crescias' }}:
{{ $actionUrl }}

@endif
@foreach ($outro as $lineText)
{{ $lineText }}

@endforeach
Warm regards,
The Crescias Team

--
{{ config('crescias.site_name', 'Crescias') }}
{{ $companyDescription }}
Website: {{ $siteUrl }}
Contact & support: {{ $supportUrl }}
Follow: X {{ $social['x'] ?? '' }} | LinkedIn {{ $social['linkedin'] ?? '' }} | Instagram {{ $social['instagram'] ?? '' }}
© {{ date('Y') }} {{ config('crescias.site_name', 'Crescias') }}. All rights reserved.
