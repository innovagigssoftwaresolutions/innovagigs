<?php

use App\Mail\CresciasMail;
use App\Models\User;
use App\Notifications\QueuedResetPassword;
use App\Notifications\QueuedVerifyEmail;
use App\Services\CresciasNotifier;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

test('reset and verification notifications are not queueable', function () {
    expect(new QueuedVerifyEmail)->not->toBeInstanceOf(ShouldQueue::class);
    expect(new QueuedResetPassword('token'))->not->toBeInstanceOf(ShouldQueue::class);
});

test('the welcome email is delivered immediately and only once', function () {
    Mail::fake();
    Cache::flush();

    $user = User::factory()->create();

    CresciasNotifier::welcome($user);
    CresciasNotifier::welcome($user);

    Mail::assertSent(CresciasMail::class, 1);
    Mail::assertNotQueued(CresciasMail::class);
});

test('sign-in alerts are delivered immediately even with the database queue configured', function () {
    config(['queue.default' => 'database']);
    Mail::fake();

    $user = User::factory()->create(['role' => 'creator']);

    CresciasNotifier::loginAlert($user);

    expect(config('queue.default'))->toBe('database');
    Mail::assertSent(CresciasMail::class, 1);
    Mail::assertNotQueued(CresciasMail::class);
});

test('password and two-factor security alerts are delivered immediately', function () {
    Mail::fake();

    $user = User::factory()->create();

    CresciasNotifier::passwordChanged($user);
    CresciasNotifier::twoFactorChanged($user, true);

    Mail::assertSent(CresciasMail::class, 2);
    Mail::assertNotQueued(CresciasMail::class);
});

test('non-critical account emails remain on the configured database queue', function () {
    config(['queue.default' => 'database']);
    Mail::fake();

    $user = User::factory()->create();

    CresciasNotifier::accountRestored($user);

    expect(config('queue.default'))->toBe('database');
    Mail::assertQueued(CresciasMail::class, function (CresciasMail $mail) use ($user) {
        return $mail->hasTo($user->email);
    });
    Mail::assertNotSent(CresciasMail::class);
});

test('a critical email transport failure is logged and never thrown', function () {
    Cache::flush();
    Log::spy();

    Mail::shouldReceive('sendNow')
        ->once()
        ->andThrow(new RuntimeException('SMTP transport unavailable'));

    $user = User::factory()->create();

    CresciasNotifier::welcome($user);

    Log::shouldHaveReceived('error')->once();
});

test('a failed password reset email is not reported as sent', function () {
    Mail::shouldReceive('mailer')
        ->andThrow(new RuntimeException('SMTP transport unavailable'));

    $user = User::factory()->create();

    $this->post(route('password.request'), ['email' => $user->email])
        ->assertSessionHasErrors('email')
        ->assertSessionMissing('status');
});

test('a failed verification resend is not reported as sent', function () {
    Mail::shouldReceive('mailer')
        ->andThrow(new RuntimeException('SMTP transport unavailable'));

    $user = User::factory()->unverified()->create();

    $this->actingAs($user)
        ->post(route('verification.send'))
        ->assertSessionHasErrors('email')
        ->assertSessionMissing('status');
});
