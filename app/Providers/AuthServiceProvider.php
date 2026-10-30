<?php

namespace App\Providers;

use App\Models\Course;
use App\Models\CourseReviews;
use App\Models\Creators;
use App\Models\EducatorApplication;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\LessonCell;
use App\Models\LessonProgress;
use App\Models\Module;
use App\Models\User;
use App\Policies\CoursePolicy;
use App\Policies\CourseReviewsPolicy;
use App\Policies\CreatorsPolicy;
use App\Policies\EducatorApplicationPolicy;
use App\Policies\EnrollmentPolicy;
use App\Policies\LessonCellPolicy;
use App\Policies\LessonPolicy;
use App\Policies\LessonProgressPolicy;
use App\Policies\ModulePolicy;
use App\Policies\UserPolicy;
use App\Support\Entitlement;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;

class AuthServiceProvider extends ServiceProvider
{
    protected $policies = [
        Course::class => CoursePolicy::class,
        Module::class => ModulePolicy::class,
        Lesson::class => LessonPolicy::class,
        LessonCell::class => LessonCellPolicy::class,
        Creators::class => CreatorsPolicy::class,
        CourseReviews::class => CourseReviewsPolicy::class,
        Enrollment::class => EnrollmentPolicy::class,
        LessonProgress::class => LessonProgressPolicy::class,
        EducatorApplication::class => EducatorApplicationPolicy::class,
        User::class => UserPolicy::class,
    ];

    public function boot(): void
    {
        /**
         * Payment boundary gate: the single choke point for "may this user
         * open paid learning content". Backed by Entitlement::canLearn —
         * active enrollment, owner-creator, or admin. Use in routes
         * (can:learn-course,course), Livewire (Gate::authorize), and Blade
         * (@can('learn-course', $course)).
         */
        Gate::define('learn-course', fn (User $user, Course $course) => Entitlement::canLearn($user, $course));

        /** Workspace entry gates for navigation/Blade visibility (route
         * middleware remains the enforcer — these never grant access alone). */
        Gate::define('access-admin', fn (User $user) => $user->isAdmin() && ! $user->isSuspended());
        Gate::define('access-creator', fn (User $user) => $user->isCreator() && ! $user->isSuspended());
    }
}
