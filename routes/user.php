<?php

use App\Livewire\Learn\LessonPlayer;
use App\Livewire\Teach\LessonBuilder;
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Features;
use Livewire\Volt\Volt;

/*
|--------------------------------------------------------------------------
| User routes — authenticated learner/customer workspace
|--------------------------------------------------------------------------
| All routes run EnsureNotSuspended so suspended customers cannot perform
| any protected action (server-side, not just hidden UI).
*/

Route::view('dashboard', 'users.dashboard')
    ->middleware(['auth', 'not.suspended'])
    ->name('dashboard');

Route::middleware(['auth', 'not.suspended'])->group(function () {
    Route::view('my-courses', 'users.courses.show')->name('my-courses');
    Route::view('get-certificates', 'users.courses.get-certificate')->name('get-certificates');
    Route::view('my-course/{slug}', 'users.courses.course')->name('my-course');
    Route::view('lessons/{slug}', 'users.courses.lessons')->name('lessons');
    Route::redirect('settings', 'settings/profile');

    // Checkout (stops at the payment step — no gateway yet, nothing is enrolled here)
    Route::get('checkout/{course:slug}', \App\Livewire\Marketplace\Checkout::class)->name('checkout');

    // Direct live wire routes using
    // Entitlement enforced twice: `can` middleware here (route level) and
    // Gate::authorize inside LessonPlayer mount/hydrate (Livewire level).
    Route::get('learn/{course:slug}/{lesson:slug}', LessonPlayer::class)
        ->middleware('can:learn-course,course')
        ->name('learn.lesson');

    Route::get('learn/{course:slug}/{lesson:slug}/cells/{cell}/download', [\App\Http\Controllers\LessonCellDownloadController::class, 'show'])
        ->middleware('can:learn-course,course')
        ->name('learn.cell.download');

    // Teacher lesson builder (creators only, enforced in the component).
    // Verification is required because this is a publishing surface.
    Route::get('teach/{courseSlug}/{lessonSlug}', LessonBuilder::class)
        ->middleware('verified')
        ->name('teach.lesson');

    Volt::route('settings/profile', 'settings.profile')->name('profile.edit');
    Volt::route('settings/password', 'settings.password')->name('user-password.edit');

    Volt::route('settings/two-factor', 'settings.two-factor')
        ->middleware(
            when(
                Features::canManageTwoFactorAuthentication()
                    && Features::optionEnabled(Features::twoFactorAuthentication(), 'confirmPassword'),
                ['password.confirm'],
                [],
            ),
        )
        ->name('two-factor.show');
});
