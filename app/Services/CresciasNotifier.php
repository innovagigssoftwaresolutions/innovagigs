<?php

namespace App\Services;

use App\Mail\CresciasMail;
use App\Models\Course;
use App\Models\EducatorApplication;
use App\Models\Enrollment;
use App\Models\User;
use App\Support\AccountContext;
use App\Support\Seo;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Central notification catalogue. Every email uses the same branded
 * CresciasMail template and the configured mail transport.
 */
class CresciasNotifier
{
    public static function welcome(User $user): void
    {
        // A registration retry must never send a second welcome email.
        $key = 'crescias:welcome:'.$user->getKey();

        if (! Cache::add($key, true, now()->addDay())) {
            return;
        }

        $sent = self::sendNow($user->email, new CresciasMail(
            mailSubject: 'Welcome to Crescias',
            recipientName: $user->name,
            heading: 'Welcome to Crescias',
            intro: 'Your account is ready. Crescias connects learners and creators through practical, accessible education — with written lessons and video lessons you can follow at your own pace.',
            details: [
                'Account' => $user->email,
                'What you get' => 'Written lessons, video lessons and practical exercises.',
                'Next step' => 'Browse courses and start learning at your own pace.',
            ],
            actionText: 'Start learning',
            actionUrl: Seo::url('/courses'),
            outro: [
                'You can manage your profile, password and security settings from your dashboard at any time.',
            ],
            preheader: 'Your Crescias account is ready. Explore written and video lessons.',
            eyebrow: 'Welcome',
        ));

        if (! $sent) {
            Cache::forget($key);
        }
    }

    public static function loginAlert(
        User $user,
        ?string $ip = null,
        ?string $device = null,
        ?\DateTimeInterface $at = null,
    ): void {
        $account = AccountContext::forUser($user);
        $at ??= now();
        $ip = $ip ?: request()->ip();
        $device = $device ?: self::deviceLabel(request()->userAgent());
        $securityUrl = Seo::url(route(AccountContext::dashboardRoute($account), [], false));

        self::sendNow($user->email, new CresciasMail(
            mailSubject: 'New sign-in to your Crescias account',
            recipientName: $user->name,
            heading: 'Successful sign-in to your account',
            intro: 'A successful sign-in to your Crescias account just occurred. If this was you, no action is needed.',
            details: [
                'Account name' => $user->name,
                'Account' => $user->email,
                'Account type' => AccountContext::label($account),
                'Date & time' => $at->format('M d, Y H:i').' UTC',
                'IP address' => $ip ?: 'Not available',
                'Device' => $device,
            ],
            actionText: 'Open my dashboard',
            actionUrl: $securityUrl,
            outro: [
                'If you do not recognise this activity, reset your password immediately and contact Crescias support so we can help secure your account.',
                'This email never contains your password, session token or any other authentication credentials.',
            ],
            preheader: 'A successful sign-in was detected on your Crescias account.',
            eyebrow: 'Account security',
        ));
    }

    /**
     * A short, reliable description of the browser/platform that signed in.
     * We intentionally avoid claiming a geographic location from an IP.
     */
    protected static function deviceLabel(?string $userAgent): string
    {
        if (! is_string($userAgent) || trim($userAgent) === '') {
            return 'Unknown device';
        }

        $browser = match (true) {
            str_contains($userAgent, 'Edg/') => 'Microsoft Edge',
            str_contains($userAgent, 'OPR/'), str_contains($userAgent, 'Opera') => 'Opera',
            str_contains($userAgent, 'Chrome/') => 'Chrome',
            str_contains($userAgent, 'Firefox/') => 'Firefox',
            str_contains($userAgent, 'Safari/') => 'Safari',
            default => 'Browser',
        };

        $platform = match (true) {
            str_contains($userAgent, 'iPhone') => 'iPhone',
            str_contains($userAgent, 'iPad') => 'iPad',
            str_contains($userAgent, 'Android') => 'Android',
            str_contains($userAgent, 'Windows') => 'Windows',
            str_contains($userAgent, 'Macintosh'), str_contains($userAgent, 'Mac OS') => 'macOS',
            str_contains($userAgent, 'Linux') => 'Linux',
            default => 'unknown device',
        };

        return $browser.' on '.$platform;
    }

    public static function passwordChanged(User $user): void
    {
        self::sendNow($user->email, new CresciasMail(
            mailSubject: 'Your Crescias password was changed',
            recipientName: $user->name,
            heading: 'Your password was changed',
            intro: 'The password for your Crescias account was updated successfully.',
            details: [
                'Time' => now()->format('M d, Y H:i').' UTC',
                'Account' => $user->email,
            ],
            actionText: 'Sign in to Crescias',
            actionUrl: Seo::url('/login'),
            outro: [
                'If you did not make this change, reset your password immediately and contact support.',
            ],
            preheader: 'Your Crescias password was updated.',
            eyebrow: 'Account security',
        ));
    }

    public static function twoFactorChanged(User $user, bool $enabled): void
    {
        self::sendNow($user->email, new CresciasMail(
            mailSubject: $enabled ? 'Two-factor authentication enabled' : 'Two-factor authentication disabled',
            recipientName: $user->name,
            heading: $enabled ? 'Two-factor authentication is on' : 'Two-factor authentication is off',
            intro: $enabled
                ? 'Two-factor authentication was enabled for your Crescias account. You will now need your authenticator app when signing in.'
                : 'Two-factor authentication was disabled for your Crescias account. Your account is now protected by your password only.',
            details: [
                'Time' => now()->format('M d, Y H:i').' UTC',
                'Account' => $user->email,
            ],
            actionText: 'Review security settings',
            actionUrl: Seo::url('/settings/two-factor'),
            outro: [
                'If you did not make this change, contact support immediately.',
            ],
            preheader: 'A two-factor authentication change was made to your account.',
            eyebrow: 'Account security',
        ));
    }

    public static function accountSuspended(User $user, string $accountType = 'account', ?string $reason = null): void
    {
        self::send($user->email, new CresciasMail(
            mailSubject: 'Important update about your Crescias account',
            recipientName: $user->name,
            heading: 'Your account has been suspended',
            intro: 'Access to your '.$accountType.' on Crescias has been temporarily suspended by our moderation team.',
            details: array_filter([
                'Account' => $user->email,
                'Reason' => $reason ?: 'No reason was provided.',
                'Support' => config('crescias.support_url', 'https://crescias.com/contact'),
            ]),
            actionText: 'Contact support',
            actionUrl: (string) config('crescias.support_url', 'https://crescias.com/contact'),
            outro: [
                'If you believe this was a mistake, please contact our support team so we can review it.',
            ],
            preheader: 'An important update about your Crescias account access.',
            eyebrow: 'Account update',
        ));
    }

    public static function accountRestored(User $user, string $accountType = 'account'): void
    {
        self::send($user->email, new CresciasMail(
            mailSubject: 'Your Crescias account access has been restored',
            recipientName: $user->name,
            heading: 'Your access is restored',
            intro: 'Your '.$accountType.' on Crescias has been restored. You can sign in and continue where you left off.',
            details: [
                'Account' => $user->email,
            ],
            actionText: 'Sign in to Crescias',
            actionUrl: Seo::url('/login'),
            outro: [
                'Thank you for your patience while we reviewed this.',
            ],
            preheader: 'Your Crescias account access has been restored.',
            eyebrow: 'Account update',
        ));
    }

    public static function courseSubmitted(Course $course, bool $resubmission = false, ?string $creatorName = null): void
    {
        $email = self::creatorEmail($course);

        if (! $email) {
            return;
        }

        self::send($email, new CresciasMail(
            mailSubject: $resubmission ? 'Your course was resubmitted for review' : 'Your course was submitted for review',
            recipientName: $creatorName ?: self::creatorName($course),
            heading: $resubmission ? 'Your course is back in review' : 'Your course is awaiting review',
            intro: $resubmission
                ? 'Your updated course has been resubmitted to the Crescias moderation team. It will stay private until an administrator approves it.'
                : 'Thanks for submitting your course to Crescias. Our moderation team will review the course content before it becomes publicly available.',
            details: [
                'Course' => $course->name,
                'Submitted' => ($course->submitted_at ?? now())->format('M d, Y H:i').' UTC',
                'Status' => 'Pending review',
            ],
            actionText: 'Open course builder',
            actionUrl: Seo::url(route('creator.courses.edit', $course, false)),
            outro: [
                'You will receive an email as soon as the review is complete. You can continue editing while the course is in review; editing cancels the current submission so an administrator never reviews stale content.',
            ],
            preheader: 'Your course is in the Crescias moderation queue.',
            eyebrow: 'Course moderation',
        ));
    }

    public static function courseResubmittedToAdmin(Course $course): void
    {
        self::notifyAdmins(new CresciasMail(
            mailSubject: 'Course resubmitted for review: '.$course->name,
            recipientName: 'Crescias Administrator',
            heading: 'A course was resubmitted',
            intro: 'A creator has resubmitted a course after changes. It is waiting in the moderation queue.',
            details: [
                'Course' => $course->name,
                'Creator' => self::creatorName($course),
                'Submitted' => ($course->submitted_at ?? now())->format('M d, Y H:i').' UTC',
            ],
            actionText: 'Review course',
            actionUrl: Seo::url(route('admin.courses.show', $course, false)),
            outro: ['Inspect every module, lesson and learning material before approving.'],
            preheader: 'A course was resubmitted to the moderation queue.',
            eyebrow: 'Admin moderation',
        ));
    }

    public static function courseSubmittedToAdmin(Course $course): void
    {
        self::notifyAdmins(new CresciasMail(
            mailSubject: 'New course awaiting review: '.$course->name,
            recipientName: 'Crescias Administrator',
            heading: 'A new course needs review',
            intro: 'A creator has submitted a course for moderation. It is not public until an administrator approves it.',
            details: [
                'Course' => $course->name,
                'Creator' => self::creatorName($course),
                'Category' => $course->meta['category'] ?? 'Uncategorised',
                'Submitted' => ($course->submitted_at ?? now())->format('M d, Y H:i').' UTC',
            ],
            actionText: 'Open moderation queue',
            actionUrl: Seo::url(route('admin.courses.show', $course, false)),
            outro: ['Preview the actual lessons and materials before making a decision.'],
            preheader: 'A new course is waiting in the moderation queue.',
            eyebrow: 'Admin moderation',
        ));
    }

    public static function courseApproved(Course $course): void
    {
        $email = self::creatorEmail($course);

        if (! $email) {
            return;
        }

        self::send($email, new CresciasMail(
            mailSubject: 'Your course is approved and live',
            recipientName: self::creatorName($course),
            heading: 'Your course is live',
            intro: 'Good news — your course has been approved and is now publicly available on Crescias.',
            details: [
                'Course' => $course->name,
                'Approved' => ($course->approved_at ?? now())->format('M d, Y H:i').' UTC',
                'Status' => 'Published',
            ],
            actionText: 'View your course',
            actionUrl: Seo::courseUrl($course),
            outro: [
                'Learners can now discover and enrol in your course. You can keep improving it from your creator workspace.',
            ],
            preheader: 'Your course has been approved and published.',
            eyebrow: 'Course moderation',
        ));
    }

    public static function courseRejected(Course $course, string $reason): void
    {
        $email = self::creatorEmail($course);

        if (! $email) {
            return;
        }

        self::send($email, new CresciasMail(
            mailSubject: 'Your course was not approved',
            recipientName: self::creatorName($course),
            heading: 'Course review decision',
            intro: 'Thank you for submitting your course. After review, our moderation team could not approve it in its current form.',
            details: [
                'Course' => $course->name,
                'Reason' => $reason,
                'Status' => 'Rejected',
            ],
            actionText: 'Edit and resubmit',
            actionUrl: Seo::url(route('creator.courses.edit', $course, false)),
            outro: [
                'You can address the feedback, save your changes and resubmit the course for another review.',
            ],
            preheader: 'A moderation decision is available for your course.',
            eyebrow: 'Course moderation',
        ));
    }

    public static function courseChangesRequested(Course $course, string $feedback): void
    {
        $email = self::creatorEmail($course);

        if (! $email) {
            return;
        }

        self::send($email, new CresciasMail(
            mailSubject: 'Changes requested for your course',
            recipientName: self::creatorName($course),
            heading: 'Our team requested some changes',
            intro: 'The moderation team reviewed your course and would like you to make a few changes before it can be approved.',
            details: [
                'Course' => $course->name,
                'Feedback' => $feedback,
                'Status' => 'Changes requested',
            ],
            actionText: 'Update your course',
            actionUrl: Seo::url(route('creator.courses.edit', $course, false)),
            outro: [
                'When you are ready, submit the course for review again. It will remain private until approved.',
            ],
            preheader: 'The moderation team requested changes to your course.',
            eyebrow: 'Course moderation',
        ));
    }

    public static function courseSuspended(Course $course, ?string $reason = null): void
    {
        $email = self::creatorEmail($course);

        if (! $email) {
            return;
        }

        self::send($email, new CresciasMail(
            mailSubject: 'Your course has been suspended',
            recipientName: self::creatorName($course),
            heading: 'Your course was suspended',
            intro: 'A course on your Crescias creator account has been suspended by an administrator. It is no longer publicly visible or purchasable.',
            details: [
                'Course' => $course->name,
                'Reason' => $reason ?: 'No reason was provided.',
                'Status' => 'Suspended',
            ],
            actionText: 'Contact support',
            actionUrl: (string) config('crescias.support_url', 'https://crescias.com/contact'),
            outro: [
                'Existing enrolments and learning records are preserved. Our team can restore the course after review.',
            ],
            preheader: 'A course on your account has been suspended.',
            eyebrow: 'Course moderation',
        ));
    }

    public static function enrollmentConfirmed(Enrollment $enrollment): void
    {
        $user = $enrollment->user;
        $course = $enrollment->course;

        if (! $user || ! $course) {
            return;
        }

        self::send($user->email, new CresciasMail(
            mailSubject: 'You are enrolled in '.$course->name,
            recipientName: $user->name,
            heading: 'Your course access is confirmed',
            intro: 'You now have access to your new Crescias course. Your progress is saved as you work through each lesson.',
            details: [
                'Course' => $course->name,
                'Instructor' => self::creatorName($course),
                'Price paid' => (float) ($enrollment->price_paid ?? 0) > 0
                    ? '₦'.number_format((float) $enrollment->price_paid, 2)
                    : 'Free',
            ],
            actionText: 'Start learning',
            actionUrl: Seo::courseUrl($course),
            outro: [
                'You can find this course in My Learning at any time.',
            ],
            preheader: 'Your enrolment in '.$course->name.' is confirmed.',
            eyebrow: 'Learning',
        ));
    }

    public static function newEducatorApplicationToAdmin(EducatorApplication $application): void
    {
        self::notifyAdmins(new CresciasMail(
            mailSubject: 'New educator application: '.$application->name,
            recipientName: 'Crescias Administrator',
            heading: 'A new educator application needs review',
            intro: 'A new application to teach on Crescias is waiting for an administrator decision.',
            details: [
                'Applicant' => $application->name,
                'Email' => $application->email,
                'Submitted' => $application->created_at?->format('M d, Y H:i').' UTC',
            ],
            actionText: 'Review application',
            actionUrl: Seo::url(route('admin.educator-applications.show', $application, false)),
            outro: ['Approve or reject the application from the admin workspace.'],
            preheader: 'A new educator application is waiting for review.',
            eyebrow: 'Admin notification',
        ));
    }

    /**
     * @return array<int, string>
     */
    public static function adminEmails(): array
    {
        $configured = trim((string) config('crescias.admin_notification_email'));

        if ($configured !== '' && filter_var($configured, FILTER_VALIDATE_EMAIL)) {
            return [$configured];
        }

        return User::query()
            ->where('role', 'admin')
            ->whereNull('suspended_at')
            ->pluck('email')
            ->filter(fn ($email) => is_string($email) && filter_var($email, FILTER_VALIDATE_EMAIL))
            ->unique()
            ->values()
            ->all();
    }

    protected static function notifyAdmins(CresciasMail $mail): void
    {
        foreach (self::adminEmails() as $email) {
            self::send($email, $mail);
        }
    }

    /**
     * Deliver a critical email through the configured transport immediately.
     *
     * Used for welcome, sign-in/security alerts and other time-sensitive
     * account emails so they never wait for the five-minute queue cron.
     * Returns false when the transport rejected the message; callers decide
     * how to surface that failure (never as success).
     */
    protected static function sendNow(?string $email, CresciasMail $mail): bool
    {
        if (! $email || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return false;
        }

        try {
            // sendNow() bypasses the ShouldQueue contract on CresciasMail.
            Mail::sendNow($mail->to($email));

            return true;
        } catch (\Throwable $e) {
            // Email delivery must never break the underlying business action.
            // Never log reset/verification tokens or SMTP credentials here.
            Log::error('Crescias critical email could not be delivered.', [
                'recipient' => $email,
                'subject' => $mail->mailSubject,
                'exception' => $e::class,
                'message' => $e->getMessage(),
            ]);

            return false;
        }
    }

    protected static function send(?string $email, CresciasMail $mail): void
    {
        if (! $email || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return;
        }

        try {
            // Queue after the surrounding DB transaction commits so a
            // creator/admin never receives an email for a write that rolled
            // back. Mail::fake() still records the mailable immediately.
            Mail::to($email)->queue($mail->afterCommit());
        } catch (\Throwable $e) {
            // Email delivery must never break the underlying business action.
            report($e);
        }
    }

    public static function creatorEmail(Course $course): ?string
    {
        $creator = $course->creator;

        if (! $creator) {
            return null;
        }

        $email = $creator->email ?: $creator->user?->email;

        return is_string($email) && filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : null;
    }

    public static function creatorName(Course $course): string
    {
        return $course->creator?->name ?: 'Crescias Educator';
    }
}
