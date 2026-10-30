<!DOCTYPE html>
<html>
<body style="font-family: Arial, sans-serif; color: #1f2937; line-height: 1.6; max-width: 600px; margin: 0 auto; padding: 24px;">
    <h2 style="font-size: 20px; margin-bottom: 8px;">An update on your educator application</h2>
    <p>Hello {{ $application->name }},</p>
    <p>Thank you for your interest in teaching on <strong>Innovagigs</strong>. After review, we are unable to approve your educator application at this time.</p>
    @if($application->admin_note)
        <p style="background: #f9fafb; border: 1px solid #e5e7eb; border-radius: 8px; padding: 12px 16px;">{{ $application->admin_note }}</p>
    @endif
    <p style="color: #6b7280; font-size: 14px;">You are welcome to apply again in the future. If you believe this was a mistake, please reply to this email.</p>
    <p style="color: #6b7280; font-size: 14px;">— The Innovagigs Team</p>
</body>
</html>
