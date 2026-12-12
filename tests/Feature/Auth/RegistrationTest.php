<?php

use App\Models\User;
use App\Notifications\QueuedVerifyEmail;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;

test('registration screen can be rendered', function () {
    $response = $this->get(route('register'));

    $response->assertStatus(200);
});

test('new users can register', function () {
    $response = $this->post(route('register.store'), [
        'name' => 'John Doe',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $response->assertSessionHasNoErrors()
        ->assertRedirect(route('dashboard', absolute: false));

    $this->assertAuthenticated();
});

test('registration sends the verification email immediately', function () {
    Mail::fake();
    Notification::fake();

    $this->post(route('register.store'), [
        'name' => 'Ada Learner',
        'email' => 'ada.learner@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertSessionHasNoErrors();

    $user = User::where('email', 'ada.learner@example.com')->firstOrFail();

    Notification::assertSentTo($user, QueuedVerifyEmail::class);
    expect(new QueuedVerifyEmail)->not->toBeInstanceOf(ShouldQueue::class);
});

test('student welcome email is sent immediately', function () {
    Mail::fake();
    Notification::fake();

    $this->post(route('register.store'), [
        'name' => 'Welcome Learner',
        'email' => 'welcome.learner@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertSessionHasNoErrors();

    Mail::assertSent(\App\Mail\CresciasMail::class, function ($mail) {
        return $mail->mailSubject === 'Welcome to Crescias';
    });
    Mail::assertNotQueued(\App\Mail\CresciasMail::class);
});