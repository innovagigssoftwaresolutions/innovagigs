<?php

namespace App\Providers;

use App\Support\AccountContext;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Preserve marketplace purchase intent across login/registration.
        $this->app->singleton(
            \Laravel\Fortify\Contracts\LoginResponse::class,
            \App\Http\Responses\LoginResponse::class
        );
        $this->app->singleton(
            \Laravel\Fortify\Contracts\RegisterResponse::class,
            \App\Http\Responses\RegisterResponse::class
        );

        // Password reset must return educators/administrators to their own
        // branded login page instead of the learner /login page.
        $this->app->singleton(
            \Laravel\Fortify\Contracts\PasswordResetResponse::class,
            \App\Http\Responses\PasswordResetResponse::class
        );

        // After verifying an email, send each role back to its own workspace.
        $this->app->singleton(
            \Laravel\Fortify\Contracts\VerifyEmailResponse::class,
            \App\Http\Responses\VerifyEmailResponse::class
        );

        // Reset/verification mail is synchronous now, so surface a transport
        // failure as an error instead of Fortify's "link sent" confirmation.
        $this->app->bind(
            \Laravel\Fortify\Contracts\SuccessfulPasswordResetLinkRequestResponse::class,
            \App\Http\Responses\SuccessfulPasswordResetLinkRequestResponse::class
        );
        $this->app->singleton(
            \Laravel\Fortify\Contracts\EmailVerificationNotificationSentResponse::class,
            \App\Http\Responses\EmailVerificationNotificationSentResponse::class
        );
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Homepage cache invalidation (see PRODUCTION_READINESS.md cache strategy).
        \App\Models\Course::observe(\App\Observers\CourseObserver::class);
        \App\Models\CourseReviews::observe(\App\Observers\CourseReviewsObserver::class);
        \App\Models\Creators::observe(\App\Observers\CreatorsObserver::class);
        \App\Models\Enrollment::observe(\App\Observers\EnrollmentObserver::class);

        // Course moderation: any curriculum edit is checked against the
        // content an administrator approved.
        \App\Models\Module::observe(\App\Observers\CourseContentObserver::class);
        \App\Models\Lesson::observe(\App\Observers\CourseContentObserver::class);
        \App\Models\LessonCell::observe(\App\Observers\CourseContentObserver::class);

        // Account security emails + sign-in audit trail.
        \App\Models\User::observe(\App\Observers\UserObserver::class);

        \Illuminate\Support\Facades\Event::listen(
            \Illuminate\Auth\Events\Login::class,
            \App\Listeners\RecordUserLogin::class,
        );

        \Illuminate\Support\Facades\Event::listen(
            \Laravel\Fortify\Events\TwoFactorAuthenticationConfirmed::class,
            fn ($event) => \App\Services\CresciasNotifier::twoFactorChanged($event->user, true),
        );

        \Illuminate\Support\Facades\Event::listen(
            \Laravel\Fortify\Events\TwoFactorAuthenticationDisabled::class,
            fn ($event) => \App\Services\CresciasNotifier::twoFactorChanged($event->user, false),
        );

        // Brand Laravel's built-in password-reset notification while keeping
        // the standard ResetPassword token/flow intact. The account parameter
        // keeps the reset form and final redirect in the right role context.
        ResetPassword::toMailUsing(function ($notifiable, string $token) {
            $account = AccountContext::forUser($notifiable);

            $url = url(route('password.reset', [
                'token' => $token,
                'email' => $notifiable->getEmailForPasswordReset(),
                'account' => $account,
            ], false));

            $expires = (int) config('auth.passwords.'.config('auth.defaults.passwords').'.expire', 60);

            $data = [
                'mailSubject' => 'Reset your Crescias password',
                'recipientName' => $notifiable->name,
                'heading' => 'Reset your password',
                'intro' => 'We received a request to reset the password for your Crescias account. Use the button below to choose a new password.',
                'details' => [
                    'Account' => $notifiable->getEmailForPasswordReset(),
                    'Account type' => AccountContext::label($account),
                    'Link expires' => $expires.' minutes',
                ],
                'actionText' => 'Reset password',
                'actionUrl' => $url,
                'outro' => [
                    'If you did not request this change, you can safely ignore this email. Your current password will remain unchanged.',
                ],
                'preheader' => 'Choose a new password for your Crescias account.',
                'eyebrow' => 'Account security',
            ];

            return (new MailMessage)
                ->subject($data['mailSubject'])
                ->view('emails.branded', $data)
                ->text('emails.branded-text', $data);
        });

        // Brand Laravel's signed verification link. Delivered by the queued
        // QueuedVerifyEmail notification (see App\Models\User).
        VerifyEmail::toMailUsing(function ($notifiable, string $url) {
            $account = AccountContext::forUser($notifiable);

            $data = [
                'mailSubject' => 'Verify your Crescias email address',
                'recipientName' => $notifiable->name,
                'heading' => 'Verify your email address',
                'intro' => 'Please confirm your email address so we can keep your Crescias account secure and make sure important account emails reach you.',
                'details' => [
                    'Account' => $notifiable->getEmailForVerification(),
                    'Account type' => AccountContext::label($account),
                ],
                'actionText' => 'Verify email address',
                'actionUrl' => $url,
                'outro' => [
                    'This verification link expires automatically for your security.',
                    'If you did not create a Crescias account, you can safely ignore this email.',
                ],
                'preheader' => 'Confirm your email address for Crescias.',
                'eyebrow' => 'Email verification',
            ];

            return (new MailMessage)
                ->subject($data['mailSubject'])
                ->view('emails.branded', $data)
                ->text('emails.branded-text', $data);
        });
    }
}
