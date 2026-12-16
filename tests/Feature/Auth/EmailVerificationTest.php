<?php

use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;

test('email verification screen can be rendered', function () {
    $user = User::factory()->unverified()->create();

    $response = $this->actingAs($user)->get(route('verification.notice'));

    $response->assertStatus(200);
});

test('email can be verified', function () {
    $user = User::factory()->unverified()->create();

    Event::fake();

    $verificationUrl = URL::temporarySignedRoute(
        'verification.verify',
        now()->addMinutes(60),
        ['id' => $user->id, 'hash' => sha1($user->email)]
    );

    $response = $this->actingAs($user)->get($verificationUrl);

    Event::assertDispatched(Verified::class);

    expect($user->fresh()->hasVerifiedEmail())->toBeTrue();
    $response->assertRedirect(route('dashboard', absolute: false).'?verified=1');
});

test('email is not verified with invalid hash', function () {
    $user = User::factory()->unverified()->create();

    $verificationUrl = URL::temporarySignedRoute(
        'verification.verify',
        now()->addMinutes(60),
        ['id' => $user->id, 'hash' => sha1('wrong-email')]
    );

    $this->actingAs($user)->get($verificationUrl);

    expect($user->fresh()->hasVerifiedEmail())->toBeFalse();
});

test('already verified user visiting verification link is redirected without firing event again', function () {
    $user = User::factory()->create([
        'email_verified_at' => now(),
    ]);

    Event::fake();

    $verificationUrl = URL::temporarySignedRoute(
        'verification.verify',
        now()->addMinutes(60),
        ['id' => $user->id, 'hash' => sha1($user->email)]
    );

    $this->actingAs($user)->get($verificationUrl)
        ->assertRedirect(route('dashboard', absolute: false).'?verified=1');

    expect($user->fresh()->hasVerifiedEmail())->toBeTrue();
    Event::assertNotDispatched(Verified::class);
});

test('unverified users can still see their dashboard with a verification notice', function () {
    $user = User::factory()->unverified()->create();

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Verify your email address')
        ->assertSee($user->email);
});

test('verified users do not see the verification notice', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertDontSee('Verify your email address');
});

test('the verification banner sends a new branded link immediately', function () {
    Notification::fake();

    $user = User::factory()->unverified()->create();

    $this->actingAs($user);

    Livewire::test(\App\Livewire\Auth\VerifyEmailBanner::class)
        ->call('resend')
        ->assertSet('feedback', 'verification-link-sent');

    Notification::assertSentTo($user, \App\Notifications\QueuedVerifyEmail::class);
});

test('the verification banner throttles repeated resend requests', function () {
    Notification::fake();

    $user = User::factory()->unverified()->create();

    \Illuminate\Support\Facades\RateLimiter::clear('verification-resend:'.$user->id);

    $this->actingAs($user);

    $component = Livewire::test(\App\Livewire\Auth\VerifyEmailBanner::class);

    $component->call('resend');
    $component->call('resend');
    $component->call('resend');
    $component->call('resend')->assertSet('feedback', 'too-many-requests');

    Notification::assertSentToTimes($user, \App\Notifications\QueuedVerifyEmail::class, 3);
});

test('verification success message is shown on the dashboard', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('dashboard', ['verified' => 1]))
        ->assertOk()
        ->assertSee('Your email address is verified');
});

test('educator verification redirects to the creator workspace', function () {
    $user = User::factory()->unverified()->create(['role' => 'creator']);

    $verificationUrl = URL::temporarySignedRoute(
        'verification.verify',
        now()->addMinutes(60),
        ['id' => $user->id, 'hash' => sha1($user->email)]
    );

    $this->actingAs($user)->get($verificationUrl)
        ->assertRedirect(route('creator.dashboard', absolute: false).'?verified=1');
});

test('administrator verification redirects to the admin workspace', function () {
    $user = User::factory()->unverified()->create(['role' => 'admin']);

    $verificationUrl = URL::temporarySignedRoute(
        'verification.verify',
        now()->addMinutes(60),
        ['id' => $user->id, 'hash' => sha1($user->email)]
    );

    $this->actingAs($user)->get($verificationUrl)
        ->assertRedirect(route('admin.dashboard', absolute: false).'?verified=1');
});

test('unverified educators see the verification notice on their dashboard', function () {
    $user = User::factory()->unverified()->create(['role' => 'creator']);

    \App\Models\Creators::create([
        'user_id' => $user->id,
        'name' => $user->name,
        'email' => $user->email,
    ]);

    $this->actingAs($user)
        ->get(route('creator.dashboard'))
        ->assertOk()
        ->assertSee('Verify your email address')
        ->assertSee($user->email);
});

test('unverified administrators are sent to the verification notice', function () {
    $user = User::factory()->unverified()->create(['role' => 'admin']);

    $this->actingAs($user)
        ->get(route('admin.dashboard'))
        ->assertRedirect(route('verification.notice'));
});

test('unverified educators cannot open course publishing screens', function () {
    $user = User::factory()->unverified()->create(['role' => 'creator']);
    \App\Models\Creators::create([
        'user_id' => $user->id,
        'name' => $user->name,
        'email' => $user->email,
    ]);

    $this->actingAs($user)
        ->get(route('creator.courses.create'))
        ->assertRedirect(route('verification.notice'));
});