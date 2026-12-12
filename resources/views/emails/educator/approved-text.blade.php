Hello {{ $application->name }},

Your application to become an educator on Crescias has been approved.

Creator login: {{ route('creator.login') }}
Email: {{ $application->email }}
Temporary password: {{ $temporaryPassword }}

Please change your password after your first sign-in. This temporary password is for your first sign-in only.

Warm regards,
The Crescias Team

--
{{ config('crescias.site_name', 'Crescias') }}
Website: {{ config('crescias.site_url', 'https://crescias.com') }}
Contact & support: {{ config('crescias.support_url', 'https://crescias.com/contact') }}
© {{ date('Y') }} {{ config('crescias.site_name', 'Crescias') }}. All rights reserved.
