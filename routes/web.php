<?php

use Livewire\Volt\Volt;
use Laravel\Fortify\Features;
use App\Livewire\Learn\LessonPlayer;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
})->name('home');

Route::view('courses', 'home.courses.courses')->name('courses');
Route::view('courses/{slug}', 'home.courses.show')->name('course.show');

Route::view('dashboard', 'users.dashboard')
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::middleware(['auth'])->group(function () {
    Route::view('my-courses', 'users.courses.show')->name('my-courses');
    Route::view('get-certificates', 'users.courses.get-certificate')->name('get-certificates');
    Route::view('my-course/{slug}', 'users.courses.course')->name('my-course');
    Route::view('lessons/{slug}', 'users.courses.lessons')->name('lessons');
    Route::redirect('settings', 'settings/profile');

    // Direct live wire routes using 
    Route::get('learn/{course:slug}/{lesson:slug}',LessonPlayer::class)->name('learn.lesson');

    Volt::route('settings/profile', 'settings.profile')->name('profile.edit');
    Volt::route('settings/password', 'settings.password')->name('user-password.edit');
    Volt::route('settings/appearance', 'settings.appearance')->name('appearance.edit');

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



require __DIR__ . '/admin.php';
