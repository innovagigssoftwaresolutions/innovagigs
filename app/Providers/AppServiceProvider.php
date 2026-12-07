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
    }
}
