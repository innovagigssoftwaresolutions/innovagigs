Hello {{ $application->name }},

An update on your Crescias educator application.

Thank you for your interest in teaching on Crescias. After review, we are unable to approve your educator application at this time.
@if ($application->admin_note)

Feedback: {{ $application->admin_note }}
@endif

You are welcome to apply again in the future. If you believe this was a mistake, please contact support: {{ config('crescias.support_url', 'https://crescias.com/contact') }}

Warm regards,
The Crescias Team

--
{{ config('crescias.site_name', 'Crescias') }}
Website: {{ config('crescias.site_url', 'https://crescias.com') }}
Contact & support: {{ config('crescias.support_url', 'https://crescias.com/contact') }}
© {{ date('Y') }} {{ config('crescias.site_name', 'Crescias') }}. All rights reserved.
