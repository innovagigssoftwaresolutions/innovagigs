Hello {{ $application->name }},

Your application to become an educator on Crescias has been approved.

Your creator workspace is ready. Sign in, then confirm your email address from your dashboard to unlock course publishing.

Creator login: {{ route('creator.login') }}
Email: {{ $application->email }}
@if ($usedExistingPassword)
Password: Use the password you already use for this Crescias account. It has not been changed.
@else
Temporary password: {{ $temporaryPassword }}

Please change your password after your first sign-in. This temporary password is for your first sign-in only.
@endif

Warm regards,
The Crescias Team

--
{{ config('crescias.site_name', 'Crescias') }}
Website: {{ config('crescias.site_url', 'https://crescias.com') }}
Contact & support: {{ config('crescias.support_url', 'https://crescias.com/contact') }}
© {{ date('Y') }} {{ config('crescias.site_name', 'Crescias') }}. All rights reserved.
