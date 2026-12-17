<?php

/*
|--------------------------------------------------------------------------
| Web routes — domain entry point
|--------------------------------------------------------------------------
| Responsibilities are separated per file; this file only loads them:
|   home.php    → public marketplace pages
|   user.php    → authenticated learner/customer workspace
|   creator.php → approved educator workspace
|   admin.php   → platform administration workspace
*/

use Illuminate\Support\Facades\Route;

Route::post('webhooks/bachs', [\App\Http\Controllers\BachsWebhookController::class, 'handle'])
    ->name('webhooks.bachs');

Route::middleware('auth')->group(function () {
    Route::get('payment/success/{payment}', [\App\Http\Controllers\PaymentStatusController::class, 'success'])
        ->name('payment.success');
    Route::get('payment/cancel/{payment}', [\App\Http\Controllers\PaymentStatusController::class, 'cancel'])
        ->name('payment.cancel');
    Route::get('payment/status/{payment}', [\App\Http\Controllers\PaymentStatusController::class, 'status'])
        ->middleware('throttle:30,1')
        ->name('payment.status');
});

require __DIR__.'/home.php';
require __DIR__.'/user.php';
require __DIR__.'/creator.php';
require __DIR__.'/admin.php';

Route::middleware('guest')->group(function () {
    Route::get('auth/google/redirect', [\App\Http\Controllers\Auth\GoogleAuthController::class, 'redirect'])
        ->name('auth.google.redirect');
    Route::get('auth/google/callback', [\App\Http\Controllers\Auth\GoogleAuthController::class, 'callback'])
        ->name('auth.google.callback');
});

Route::get('email/unsubscribe/{user}', function (\Illuminate\Http\Request $request, \App\Models\User $user) {
    abort_unless($request->hasValidSignature(), 403);
    $user->forceFill(['marketing_unsubscribed_at' => now()])->save();
    return response()->view('pages.unsubscribe', ['email' => $user->email], 200);
})->name('email.unsubscribe');

// Local-only developer tooling (email previews). Never loaded in production.
if (app()->environment('local')) {
    require __DIR__.'/dev.php';
}
