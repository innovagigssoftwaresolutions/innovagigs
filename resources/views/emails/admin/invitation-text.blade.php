Hello {{ $adminName }},

An administrator account has been created for you on Crescias.

Admin login: {{ $loginUrl }}
Email: {{ $adminEmail }}
Temporary password: {{ $temporaryPassword }}

First sign-in:
1. Open the admin login URL and sign in with your email and temporary password.
2. You will be asked to set a new password immediately — choose a strong, unique one.
3. Do not share this email or your password with anyone.

If you did not expect this account, please contact the primary administrator.

Warm regards,
The Crescias Team

--
{{ config('crescias.site_name', 'Crescias') }}
Website: {{ config('crescias.site_url', 'https://crescias.com') }}
Contact & support: {{ config('crescias.support_url', 'https://crescias.com/contact') }}
© {{ date('Y') }} {{ config('crescias.site_name', 'Crescias') }}. All rights reserved.
