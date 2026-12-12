Hello {{ $application->name }},

Thanks — we received your Crescias educator application.

Our team is reviewing your details and will contact you as soon as a decision is made. You do not need to do anything else right now.

Applicant: {{ $application->name }}
Email: {{ $application->email }}

Warm regards,
The Crescias Team

--
{{ config('crescias.site_name', 'Crescias') }}
Website: {{ config('crescias.site_url', 'https://crescias.com') }}
Contact & support: {{ config('crescias.support_url', 'https://crescias.com/contact') }}
© {{ date('Y') }} {{ config('crescias.site_name', 'Crescias') }}. All rights reserved.
