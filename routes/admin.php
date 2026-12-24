<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Admin routes — platform management workspace (admins only)
|--------------------------------------------------------------------------
| The `admin` middleware enforces the admin role server-side plus
| suspension rules. Sidebar links are never the access control.
*/

// Dedicated admin login (same session guard/role system — branded entry point).
Route::view('admin/login', 'pages.admin-login')->name('admin.login');

// `verified` closes the only dashboard an unverified member could otherwise
// use with full privileges. The branded verification notice explains why.
Route::prefix('admin')->name('admin.')->middleware(['admin', 'verified'])->group(function () {
    Route::get('', \App\Livewire\Admin\Dashboard::class)->name('dashboard');
    Route::redirect('dashboard', '/admin')->name('dashboard.alias');

    // Users / customers
    Route::get('users', \App\Livewire\Admin\Users\Index::class)->name('users.index');
    Route::get('users/{user}', \App\Livewire\Admin\Users\Show::class)->name('users.show');

    // Creators
    Route::get('creators', \App\Livewire\Admin\Creators\Index::class)->name('creators.index');
    Route::get('creators/{creator}', \App\Livewire\Admin\Creators\Show::class)->name('creators.show');

    // Courses + content moderation
    Route::get('courses', \App\Livewire\Admin\Courses\Index::class)->name('courses.index');
    Route::get('courses/{course}/preview/{lesson?}', \App\Livewire\Admin\Courses\Preview::class)->name('courses.preview');
    Route::get('courses/{course}', \App\Livewire\Admin\Courses\Show::class)->name('courses.show');

    // Commerce (enrollments are the purchase/order records)
    Route::get('purchases', \App\Livewire\Admin\Purchases\Index::class)->name('purchases.index');

    // Reviews moderation
    Route::get('reviews', \App\Livewire\Admin\Reviews\Index::class)->name('reviews.index');

    // Email campaigns
    Route::get('campaigns', \App\Livewire\Admin\Campaigns\Index::class)->name('campaigns.index');

    // Educator applications (existing approval workflow)
    Route::get('educator-applications', [\App\Http\Controllers\Admin\EducatorApplicationController::class, 'index'])->name('educator-applications.index');
    Route::get('educator-applications/{application}', [\App\Http\Controllers\Admin\EducatorApplicationController::class, 'show'])->name('educator-applications.show');
    Route::post('educator-applications/{application}/approve', [\App\Http\Controllers\Admin\EducatorApplicationController::class, 'approve'])->name('educator-applications.approve');
    Route::post('educator-applications/{application}/reject', [\App\Http\Controllers\Admin\EducatorApplicationController::class, 'reject'])->name('educator-applications.reject');

    // KYC & payout destination review (primary admin only, enforced in controller/component)
    Route::get('kyc', \App\Livewire\Admin\Kyc\Index::class)->name('kyc.index');
    Route::get('kyc/{submission}/document/{type}', [\App\Http\Controllers\Admin\KycDocumentController::class, 'show'])
        ->whereIn('type', ['id', 'supporting'])
        ->name('kyc.document');
    Route::get('withdrawals', \App\Livewire\Admin\Withdrawals\Index::class)->name('withdrawals.index');

    // Administrators
    Route::get('administrators', \App\Livewire\Admin\Administrators\Index::class)->name('administrators.index');
    Route::get('administrators/create', \App\Livewire\Admin\Administrators\Create::class)->name('administrators.create');

    // Account + system
    Route::get('profile', \App\Livewire\Admin\Profile::class)->name('profile');
    Route::get('settings', \App\Livewire\Admin\Settings::class)->name('settings');
});
