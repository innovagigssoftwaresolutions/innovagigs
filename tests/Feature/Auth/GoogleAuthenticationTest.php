<?php

use App\Models\Creators;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Laravel\Socialite\Socialite;
use Laravel\Socialite\Two\User as GoogleUser;

function fakeGoogleOAuthUser(array $attributes = []): GoogleUser
{
    return GoogleUser::fake(array_merge([
        'id' => 'google-student-123',
        'name' => 'Google Student',
        'email' => 'google.student@example.com',
        'email_verified' => true,
    ], $attributes));
}

function fakeGoogleCallback(array $attributes = [], string $intent = 'login')
{
    Socialite::fake('google', fakeGoogleOAuthUser($attributes));

    return test()->withSession(['google_auth_intent' => $intent])
        ->get(route('auth.google.callback'));
}

test('google service configuration is present and the redirect route uses state', function () {
    config([
        'services.google' => [
            'client_id' => 'test-google-client-id',
            'client_secret' => 'test-google-client-secret',
            'redirect' => route('auth.google.callback'),
        ],
    ]);

    $response = $this->get(route('auth.google.redirect', ['intent' => 'register']));

    $response->assertRedirectContains('accounts.google.com');
    expect(session('state'))->toBeString()->not->toBeEmpty();
    expect(session('google_auth_intent'))->toBe('register');
});

test('google callback creates and authenticates a verified student with a regenerated session', function () {
    Mail::fake();

    $oldSessionId = $this->app['session']->driver()->getId();

    $response = fakeGoogleCallback(['email' => 'new.student@example.com'], 'register');

    $response->assertRedirect(route('dashboard'));
    $user = User::where('email', 'new.student@example.com')->firstOrFail();

    expect($user->role)->toBe('user')
        ->and($user->google_id)->toBe('google-student-123')
        ->and($user->email_verified_at)->not->toBeNull()
        ->and($user->password)->not->toBe('fake-password');
    $this->assertAuthenticatedAs($user);
    expect($this->app['session']->driver()->getId())->not->toBe($oldSessionId);
});

test('google callback links an existing student with the same verified email', function () {
    $student = User::factory()->unverified()->withoutTwoFactor()->create([
        'email' => 'google.student@example.com',
        'role' => 'user',
    ]);

    $response = fakeGoogleCallback();

    $response->assertRedirect(route('dashboard'));
    expect(User::count())->toBe(1)
        ->and($student->fresh()->google_id)->toBe('google-student-123')
        ->and($student->fresh()->email_verified_at)->not->toBeNull();
    $this->assertAuthenticatedAs($student);
});

test('an existing google-linked student can sign in without creating another account', function () {
    $student = User::factory()->withoutTwoFactor()->create([
        'google_id' => 'google-student-123',
        'email' => 'google.student@example.com',
        'role' => 'user',
    ]);

    $response = fakeGoogleCallback();

    $response->assertRedirect(route('dashboard'));
    expect(User::count())->toBe(1);
    $this->assertAuthenticatedAs($student);
});

test('google authentication cannot authenticate administrator accounts', function () {
    $admin = User::factory()->create([
        'email' => 'google.student@example.com',
        'google_id' => 'google-student-123',
        'role' => 'admin',
    ]);

    $response = fakeGoogleCallback();

    $response->assertRedirect(route('login'))->assertSessionHasErrors('email');
    $this->assertGuest();
    expect($admin->fresh()->google_id)->toBe('google-student-123');
});

test('google authentication cannot authenticate educator accounts', function () {
    $educator = User::factory()->create([
        'email' => 'google.student@example.com',
        'google_id' => 'google-student-123',
        'role' => 'creator',
    ]);

    $response = fakeGoogleCallback();

    $response->assertRedirect(route('login'))->assertSessionHasErrors('email');
    $this->assertGuest();
    expect($educator->fresh()->role)->toBe('creator');
});

test('google authentication cannot create an account for an existing creator profile', function () {
    Creators::create([
        'name' => 'Existing Educator',
        'email' => 'google.student@example.com',
    ]);

    fakeGoogleCallback();

    $this->assertGuest();
    expect(User::count())->toBe(0);
});

test('suspended google-linked students cannot sign in', function () {
    User::factory()->withoutTwoFactor()->create([
        'email' => 'google.student@example.com',
        'google_id' => 'google-student-123',
        'role' => 'user',
        'suspended_at' => now(),
    ]);

    $response = fakeGoogleCallback();

    $response->assertRedirect(route('login'))->assertSessionHasErrors('email');
    $this->assertGuest();
});

test('unverified google email claims cannot create or link accounts', function () {
    fakeGoogleCallback(['email_verified' => false], 'register')
        ->assertRedirect(route('register'))
        ->assertSessionHasErrors('email');

    $this->assertGuest();
    expect(User::count())->toBe(0);
});

test('cancelled google authentication returns to the originating student auth page', function () {
    $this->withSession(['google_auth_intent' => 'register'])
        ->get(route('auth.google.callback', ['error' => 'access_denied']))
        ->assertRedirect(route('register'))
        ->assertSessionHasErrors('email');
});

test('google provider failures return a friendly authentication error', function () {
    Socialite::fake('google', fn () => throw new RuntimeException('provider failure'));

    $this->withSession(['google_auth_intent' => 'login'])
        ->get(route('auth.google.callback'))
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors('email');

    $this->assertGuest();
    expect(User::count())->toBe(0);
});

test('google callback rejects an invalid or missing oauth state', function () {
    config([
        'services.google' => [
            'client_id' => 'test-google-client-id',
            'client_secret' => 'test-google-client-secret',
            'redirect' => route('auth.google.callback'),
        ],
    ]);

    $this->get(route('auth.google.callback'))
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors('email');

    $this->assertGuest();
});

test('google login returns to the intended checkout and preserves currency', function () {
    $student = User::factory()->withoutTwoFactor()->create([
        'google_id' => 'google-student-123',
        'email' => 'google.student@example.com',
        'role' => 'user',
    ]);

    $this->withSession([
        'google_auth_intent' => 'login',
        'checkout_after_auth' => '/checkout/test-course?currency=USD',
    ]);
    $response = fakeGoogleCallback([], 'login');

    $response->assertRedirect('/checkout/test-course?currency=USD');
    $this->assertAuthenticatedAs($student);
});

test('google registration returns to the intended checkout', function () {
    Mail::fake();
    $this->withSession([
        'checkout_after_auth' => '/checkout/test-course?currency=NGN',
    ]);
    fakeGoogleCallback(
        ['email' => 'checkout.student@example.com'],
        'register'
    )->assertRedirect('/checkout/test-course?currency=NGN');
});

test('google login rejects manipulated external checkout redirects', function () {
    $student = User::factory()->withoutTwoFactor()->create([
        'google_id' => 'google-student-123',
        'email' => 'google.student@example.com',
        'role' => 'user',
    ]);

    $this->withSession([
        'google_auth_intent' => 'login',
        'checkout_after_auth' => 'https://example.com/steal',
    ]);
    fakeGoogleCallback([], 'login')->assertRedirect(route('dashboard'));

    $this->assertAuthenticatedAs($student);
});

test('google authentication cannot replace another google link on a student account', function () {
    $student = User::factory()->withoutTwoFactor()->create([
        'google_id' => 'another-google-id',
        'email' => 'google.student@example.com',
        'role' => 'user',
    ]);

    fakeGoogleCallback();

    $this->assertGuest();
    expect(User::count())->toBe(1)
        ->and($student->fresh()->google_id)->toBe('another-google-id');
});

test('google login continues through the existing two factor challenge', function () {
    User::factory()->create([
        'google_id' => 'google-student-123',
        'email' => 'google.student@example.com',
        'role' => 'user',
    ]);

    fakeGoogleCallback()->assertRedirect(route('two-factor.login'));

    $this->assertGuest();
    expect(session('login.id'))->not->toBeNull();
});

test('student login and registration pages show the responsive google button but other account pages do not', function () {
    $this->get(route('login'))
        ->assertOk()
        ->assertSee('Continue with Google')
        ->assertSee('auth/google/redirect')
        ->assertSee('w-full items-center justify-center')
        ->assertSee('aria-label="Google"', false);

    $this->get(route('register'))
        ->assertOk()
        ->assertSee('Continue with Google')
        ->assertSee('auth/google/redirect');

    $this->get(route('creator.login'))->assertDontSee('Continue with Google');
    $this->get(route('admin.login'))->assertDontSee('Continue with Google');
});

test('google id migration adds a nullable unique users column', function () {
    expect(Schema::hasColumn('users', 'google_id'))->toBeTrue();

    $uniqueGoogleIdIndexExists = collect(Schema::getIndexes('users'))->contains(
        fn (array $index) => $index['unique'] && $index['columns'] === ['google_id']
    );

    expect($uniqueGoogleIdIndexExists)->toBeTrue();
});
