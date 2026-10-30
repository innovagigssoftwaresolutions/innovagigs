<p>Hello {{ $adminName }},</p>

<p>An administrator account has been created for you on <strong>Innovagigs</strong>.</p>

<p><strong>Admin login URL:</strong> <a href="{{ $loginUrl }}">{{ $loginUrl }}</a><br>
<strong>Email:</strong> {{ $adminEmail }}</p>

<p><strong>Temporary password:</strong> {{ $temporaryPassword }}</p>

<p><strong>First-login instructions:</strong></p>
<ol>
    <li>Open the admin login URL above and sign in with your email and the temporary password.</li>
    <li>You will be asked to set a new password immediately — choose a strong, unique one.</li>
    <li>Do not share this email or your password with anyone.</li>
</ol>

<p>If you did not expect this account, please contact the primary administrator.</p>

<p>— The Innovagigs Team</p>
