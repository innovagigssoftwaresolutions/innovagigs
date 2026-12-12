Hello {{ $application->name }},

Thanks — we received your Crescias educator application.

Our team is reviewing your details and will contact you as soon as a decision is made. You do not need to do anything else right now.

Applying does not grant access to the creator workspace. You will only be able to create and publish courses after your application has been reviewed and approved.

Applicant: {{ $application->name }}
Email: {{ $application->email }}

Warm regards,
The Crescias Team

--
{{ config('crescias.site_name', 'Crescias') }}
Website: {{ config('crescias.site_url', 'https://crescias.com') }}
Contact & support: {{ config('crescias.support_url', 'https://crescias.com/contact') }}
© {{ date('Y') }} {{ config('crescias.site_name', 'Crescias') }}. All rights reserved.
