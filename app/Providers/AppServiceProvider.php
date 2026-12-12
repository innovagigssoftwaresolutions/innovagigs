<?php

namespace App\Providers;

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
        // the standard ResetPassword notification class and flow intact.
        \Illuminate\Auth\Notifications\ResetPassword::toMailUsing(function ($notifiable, string $token) {
            $url = url(route('password.reset', [
                'token' => $token,
                'email' => $notifiable->getEmailForPasswordReset(),
            ], false));

            $expires = (int) config('auth.passwords.'.config('auth.defaults.passwords').'.expire', 60);

            $data = [
                'mailSubject' => 'Reset your Crescias password',
                'recipientName' => $notifiable->name,
                'heading' => 'Reset your password',
                'intro' => 'We received a request to reset the password for your Crescias account. Use the button below to choose a new password.',
                'details' => [
                    'Account' => $notifiable->getEmailForPasswordReset(),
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

            return (new \Illuminate\Notifications\Messages\MailMessage)
                ->subject($data['mailSubject'])
                ->view('emails.branded', $data)
                ->text('emails.branded-text', $data);
        });
    }
}
