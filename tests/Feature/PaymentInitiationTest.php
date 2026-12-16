<?php

use App\Exceptions\PaymentAttemptInProgressException;
use App\Livewire\Marketplace\Checkout;
use App\Models\Course;
use App\Models\Creators;
use App\Models\Payment;
use App\Models\User;
use App\Services\PaymentService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

function createPaymentInitiationFixture(): array
{
    $creatorUser = User::factory()->create(['role' => 'creator']);
    $creator = Creators::create([
        'user_id' => $creatorUser->id,
        'name' => 'Sandbox Educator',
        'email' => $creatorUser->email,
        'balance' => 0,
    ]);
    $course = Course::create([
        'creator_id' => $creator->id,
        'name' => 'French for Beginners',
        'slug' => 'french-for-beginners-payment-test',
        'description' => 'A French language course.',
        'price' => 5000,
        'price_ngn' => 5000,
        'price_usd' => 3,
        'published' => true,
        'moderation_status' => Course::STATUS_PUBLISHED,
    ]);

    return [$creator, $course];
}

function fakeBachsCheckoutApi(): void
{
    config([
        'bachs.env' => 'sandbox',
        'bachs.base_url' => 'https://sandbox-api.bachs.io',
        'bachs.api_key' => 'sk_sandbox_test_key',
        'bachs.request_timeout' => 30,
        'bachs.connect_timeout' => 10,
    ]);

    Http::fake(function ($request) {
        if (str_ends_with($request->url(), '/v1/accounts')) {
            return Http::response([
                'id' => 'acct_sandbox_test',
                'is_active' => true,
                'capabilities' => ['payouts' => ['status' => 'active']],
            ], 201);
        }

        if (str_ends_with($request->url(), '/v1/checkout-sessions')) {
            $currency = $request['pricing']['currency'];

            return Http::response([
                'checkout_id' => 'chk_'.$currency.'_test',
                'status' => 'open',
                'checkout_url' => 'https://checkout.bachs.io/c/'.$currency.'-test',
            ], 201);
        }

        return Http::response(['error_code' => 'NOT_FOUND'], 404);
    });
}

it('sends NGN and USD checkout prices as independent decimal-string amounts', function () {
    fakeBachsCheckoutApi();
    [, $course] = createPaymentInitiationFixture();
    $ngnStudent = User::factory()->create();
    $usdStudent = User::factory()->create();

    $payments = app(PaymentService::class);
    $ngnPayment = $payments->createFor($course, $ngnStudent->id, 'NGN');
    $usdPayment = $payments->createFor($course, $usdStudent->id, 'USD');

    expect($ngnPayment->gross_amount)->toBe('5000.00')
        ->and($usdPayment->gross_amount)->toBe('3.00')
        ->and($ngnPayment->gateway_checkout_id)->toBe('chk_NGN_test')
        ->and($usdPayment->gateway_checkout_id)->toBe('chk_USD_test');

    Http::assertSent(fn ($request) => str_ends_with($request->url(), '/v1/checkout-sessions')
        && $request['pricing'] === ['currency' => 'NGN', 'amount' => '5000.00']
        && $request['transfer_data'] === ['destination' => 'acct_sandbox_test', 'amount' => '4000.00']);
    Http::assertSent(fn ($request) => str_ends_with($request->url(), '/v1/checkout-sessions')
        && $request['pricing'] === ['currency' => 'USD', 'amount' => '3.00']
        && $request['transfer_data'] === ['destination' => 'acct_sandbox_test', 'amount' => '2.40']);
});

it('retries an uncertain checkout with the same payment and idempotency key', function () {
    config([
        'bachs.env' => 'sandbox',
        'bachs.base_url' => 'https://sandbox-api.bachs.io',
        'bachs.api_key' => 'sk_sandbox_test_key',
    ]);
    $checkoutAttempts = 0;
    $checkoutKeys = [];
    Http::fake(function ($request) use (&$checkoutAttempts, &$checkoutKeys) {
        if (str_ends_with($request->url(), '/v1/accounts')) {
            return Http::response([
                'id' => 'acct_sandbox_retry',
                'is_active' => true,
                'capabilities' => [],
            ], 201);
        }

        if (str_ends_with($request->url(), '/v1/checkout-sessions')) {
            $checkoutAttempts++;
            $checkoutKeys[] = $request->headers()['Idempotency-Key'][0];
            if ($checkoutAttempts === 1) {
                throw new ConnectionException('Simulated timeout.');
            }

            return Http::response([
                'checkout_id' => 'chk_retry_test',
                'status' => 'open',
                'checkout_url' => 'https://checkout.bachs.io/c/retry-test',
            ], 201);
        }

        return Http::response(['error_code' => 'NOT_FOUND'], 404);
    });

    [, $course] = createPaymentInitiationFixture();
    $student = User::factory()->create();
    $payments = app(PaymentService::class);

    expect(fn () => $payments->createFor($course, $student->id, 'NGN'))
        ->toThrow(ConnectionException::class);

    $pendingPayment = Payment::where('user_id', $student->id)->firstOrFail();
    expect($pendingPayment->status)->toBe(Payment::REQUIRES_VERIFICATION)
        ->and(Payment::where('user_id', $student->id)->count())->toBe(1);

    $retriedPayment = $payments->createFor($course, $student->id, 'NGN');

    expect($retriedPayment->id)->toBe($pendingPayment->id)
        ->and($retriedPayment->status)->toBe(Payment::PENDING)
        ->and($checkoutAttempts)->toBe(2)
        ->and($checkoutKeys[0])->toBe($checkoutKeys[1]);
});

it('does not start a second currency while an existing attempt is unresolved', function () {
    fakeBachsCheckoutApi();
    [, $course] = createPaymentInitiationFixture();
    $student = User::factory()->create();
    $payments = app(PaymentService::class);

    $payments->createFor($course, $student->id, 'NGN');

    expect(fn () => $payments->createFor($course, $student->id, 'USD'))
        ->toThrow(PaymentAttemptInProgressException::class);
    expect(Payment::where('user_id', $student->id)->count())->toBe(1);
});

it('shows a neutral payment action and redirects to the returned secure checkout', function () {
    fakeBachsCheckoutApi();
    [, $course] = createPaymentInitiationFixture();
    $student = User::factory()->create();
    $this->actingAs($student);

    Livewire::test(Checkout::class, ['course' => $course])
        ->assertSee('Make Payment')
        ->assertDontSee('Pay with Bachs')
        ->assertSee('You will be redirected to a secure payment page')
        ->call('pay')
        ->assertRedirect('https://checkout.bachs.io/c/NGN-test');
});
