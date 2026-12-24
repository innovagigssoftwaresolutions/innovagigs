<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Creator routes — approved educator workspace
|--------------------------------------------------------------------------
| The `creator` middleware handles guests (→ branded login), suspended
| accounts (logged out + blocked server-side) and role checks.
*/

// Dedicated creator login (same session guard/role system — branded entry point).
Route::view('creator/login', 'pages.creator-login')->name('creator.login');

// Creator workspace — approved educators only. EnsureCreator also redirects
// guests to the branded creator login (not the learner login).
Route::prefix('creator')->name('creator.')->middleware(['creator'])->group(function () {
    Route::get('', \App\Livewire\Creator\Dashboard::class)->name('dashboard');
    Route::redirect('dashboard', '/creator')->name('dashboard.alias');
    Route::get('courses', \App\Livewire\Creator\Courses\Index::class)->name('courses.index');
    // Creating/editing courses is a publishing action: require a confirmed
    // email address. The workspace itself stays reachable so the banner shows.
    Route::get('courses/create', \App\Livewire\Creator\Courses\CreateCourse::class)
        ->middleware('verified')->name('courses.create');
    Route::get('courses/{course}/edit', \App\Livewire\Creator\Courses\CourseBuilder::class)
        ->middleware('verified')->name('courses.edit');
    Route::get('reviews', \App\Livewire\Creator\Reviews::class)->name('reviews');
    Route::get('income', \App\Livewire\Creator\Income::class)->name('income');
    Route::get('kyc', \App\Livewire\Creator\Kyc::class)->name('kyc');
    Route::get('withdrawals', \App\Livewire\Creator\Withdrawals::class)->name('withdrawals');
    Route::get('purchases', \App\Livewire\Creator\Purchases::class)->name('purchases');
    Route::get('profile', \App\Livewire\Creator\Profile::class)->name('profile');
    Route::get('settings/security', \App\Livewire\Creator\Security::class)->name('security');
    Route::post('logout', \App\Livewire\Creator\Actions\Logout::class)->name('logout');
    Route::view('guide', 'pages.creator-guide')->name('guide');
});
