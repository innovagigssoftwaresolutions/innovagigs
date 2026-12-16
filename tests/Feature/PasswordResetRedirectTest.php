<?php

use App\Models\User;
use App\Notifications\QueuedResetPassword;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;

test('password reset returns students to the learner login', function () {
    Notification::fake();

    $user = User::factory()->create(['role' => 'user']);
    $token = Password::broker()->createToken($user);

    $this->post(route('password.update'), [
        'token' => $token,
        'email' => $user->email,
        'password' => 'new-password-123',
        'password_confirmation' => 'new-password-123',
        'account' => 'student',
    ])->assertSessionHasNoErrors()
        ->assertRedirect(route('login', absolute: false));
});

test('password reset returns educators to the creator login', function () {
    Notification::fake();

    $user = User::factory()->create(['role' => 'creator']);
    $token = Password::broker()->createToken($user);

    $this->post(route('password.update'), [
        'token' => $token,
        'email' => $user->email,
        'password' => 'new-password-123',
        'password_confirmation' => 'new-password-123',
        'account' => 'creator',
    ])->assertSessionHasNoErrors()
        ->assertRedirect(route('creator.login', absolute: false));
});

test('password reset returns administrators to the admin login', function () {
    Notification::fake();

    $user = User::factory()->create(['role' => 'admin']);
    $token = Password::broker()->createToken($user);

    $this->post(route('password.update'), [
        'token' => $token,
        'email' => $user->email,
        'password' => 'new-password-123',
        'password_confirmation' => 'new-password-123',
        'account' => 'admin',
    ])->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.login', absolute: false));
});

test('the reset notification link carries the account context', function () {
    Notification::fake();

    $user = User::factory()->create(['role' => 'creator']);

    $this->post(route('password.request'), ['email' => $user->email]);

    Notification::assertSentTo($user, QueuedResetPassword::class, function (QueuedResetPassword $notification) use ($user) {
        $message = $notification->toMail($user);
        $url = (string) ($message->viewData['actionUrl'] ?? '');

        return str_contains($url, 'account=creator')
            && str_contains($url, urlencode($user->email))
            && str_contains($url, '/reset-password/');
    });
});

test('forgot password keeps the creator account context in the form', function () {
    $this->get(route('password.request', ['account' => 'creator']))
        ->assertOk()
        ->assertSee('name="account"', false)
        ->assertSee('value="creator"', false)
        ->assertSee(route('creator.login'), false);
});
