<!DOCTYPE html>
<html>
<body style="font-family: Arial, sans-serif; color: #1f2937; line-height: 1.6; max-width: 600px; margin: 0 auto; padding: 24px;">
    <h2 style="font-size: 20px; margin-bottom: 8px;">Congratulations, {{ $application->name }} 🎉</h2>
    <p>Your application to become an educator on <strong>Innovagigs</strong> has been <strong>approved</strong>.</p>
    <p>Here are your creator login credentials:</p>
    <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 16px 20px; margin: 16px 0;">
        <p style="margin: 4px 0;"><strong>Creator Login:</strong> <a href="{{ route('creator.login') }}">{{ route('creator.login') }}</a></p>
        <p style="margin: 4px 0;"><strong>Email:</strong> {{ $application->email }}</p>
        <p style="margin: 4px 0;"><strong>Temporary Password:</strong> <code style="background: #eef2ff; padding: 2px 8px; border-radius: 4px; font-size: 15px;">{{ $temporaryPassword }}</code></p>
    </div>
    <p style="margin: 24px 0;">
        <a href="{{ route('creator.login') }}" style="display: inline-block; background: #2563eb; color: #ffffff; text-decoration: none; padding: 12px 28px; border-radius: 8px; font-weight: bold; font-size: 14px;">Login to Creator Dashboard</a>
    </p>
    <p style="color: #b45309; font-size: 14px;"><strong>Please change your password after your first login</strong> (Account → Password). This temporary password is for your first sign-in only.</p>
    <p style="color: #6b7280; font-size: 14px;">— The Innovagigs Team</p>
</body>
</html>
