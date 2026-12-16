<?php

use App\Exceptions\PaymentAttemptInProgressException;
use App\Livewire\Marketplace\Checkout;
use App\Models\Course;
use App\Models\Creators;
use App\Models\Payment;
use App\Models\User;
use App\Services\BachsService;
use App\Services\PaymentService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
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
        && ! array_key_exists('transfer_data', $request->data()));
    Http::assertSent(fn ($request) => str_ends_with($request->url(), '/v1/checkout-sessions')
        && $request['pricing'] === ['currency' => 'USD', 'amount' => '3.00']
        && ! array_key_exists('transfer_data', $request->data()));
    Http::assertNotSent(fn ($request) => str_ends_with($request->url(), '/v1/accounts'));
});

it('sends student success and cancel return URLs in sandbox and live checkout requests', function () {
    [, $course] = createPaymentInitiationFixture();

    foreach ([
        ['sandbox', 'https://sandbox-api.bachs.io', 'sk_sandbox_test_key'],
        ['live', 'https://api.bachs.io', 'sk_live_test_key'],
    ] as [$environment, $baseUrl, $apiKey]) {
        config([
            'bachs.env' => $environment,
            'bachs.base_url' => $baseUrl,
            'bachs.api_key' => $apiKey,
            'bachs.request_timeout' => 30,
            'bachs.connect_timeout' => 10,
        ]);
        Http::fake([
            $baseUrl.'/v1/checkout-sessions' => Http::response([
                'checkout_id' => 'chk_'.$environment.'_return_test',
                'status' => 'open',
                'checkout_url' => 'https://checkout.bachs.io/c/'.$environment.'-return-test',
            ], 201),
        ]);

        $student = User::factory()->create();
        $payment = app(PaymentService::class)->createFor($course, $student->id, 'NGN');
        $expectedSuccessUrl = route('payment.success', ['payment' => $payment->internal_reference]);
        $expectedCancelUrl = route('payment.cancel', ['payment' => $payment->internal_reference]);

        expect($payment->gateway_environment)->toBe($environment);
        Http::assertSent(fn ($request) => $request->url() === $baseUrl.'/v1/checkout-sessions'
            && $request['success_url'] === $expectedSuccessUrl
            && $request['cancel_url'] === $expectedCancelUrl);
    }
});

it('allows USD only for a non-Nigerian educator and rejects forged NGN checkout', function () {
    fakeBachsCheckoutApi();
    [$creator, $course] = createPaymentInitiationFixture();
    $creator->update(['meta' => ['country' => 'US']]);
    $student = User::factory()->create();

    expect(fn () => app(PaymentService::class)->createFor($course, $student->id, 'NGN'))
        ->toThrow(RuntimeException::class, 'NGN checkout is not available');

    $payment = app(PaymentService::class)->createFor($course, $student->id, 'USD');
    expect($payment->currency)->toBe('USD')
        ->and($payment->gross_amount)->toBe('3.00');

    Http::assertSent(fn ($request) => str_ends_with($request->url(), '/v1/checkout-sessions')
        && $request['pricing'] === ['currency' => 'USD', 'amount' => '3.00']);
    Http::assertNotSent(fn ($request) => str_ends_with($request->url(), '/v1/checkout-sessions')
        && $request['pricing']['currency'] === 'NGN');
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

it('does not retry a legacy connected-account checkout as a new payment', function () {
    config([
        'bachs.env' => 'sandbox',
        'bachs.base_url' => 'https://sandbox-api.bachs.io',
        'bachs.api_key' => 'sk_sandbox_test_key',
    ]);
    Http::fake();
    [, $course] = createPaymentInitiationFixture();
    $student = User::factory()->create();
    Payment::create([
        'user_id' => $student->id,
        'course_id' => $course->id,
        'creator_id' => $course->creator_id,
        'internal_reference' => 'CRS-LEGACY-CHECKOUT',
        'status' => Payment::REQUIRES_VERIFICATION,
        'currency' => 'NGN',
        'gross_amount' => '5000.00',
        'commission_percentage' => '20.0000',
        'gateway_payload' => [
            'checkout_request' => [
                'pricing' => ['currency' => 'NGN', 'amount' => '5000.00'],
                'transfer_data' => ['destination' => 'acct_old', 'amount' => '4000.00'],
            ],
        ],
    ]);

    expect(fn () => app(PaymentService::class)->createFor($course, $student->id, 'NGN'))
        ->toThrow(PaymentAttemptInProgressException::class);
    Http::assertNothingSent();
});

it('logs safe field identifiers for Bachs validation failures', function () {
    config([
        'bachs.env' => 'sandbox',
        'bachs.base_url' => 'https://sandbox-api.bachs.io',
        'bachs.api_key' => 'sk_sandbox_test_key',
    ]);
    Http::fake([
        'sandbox-api.bachs.io/v1/accounts' => Http::response([
            'error_code' => 'VALIDATION_ERROR',
            'errors' => [[
                'field' => 'contact_email',
                'type' => 'invalid',
                'code' => 'email_not_persons_own',
                'message' => 'private.user@example.com is not permitted',
            ]],
        ], 400),
    ]);
    Log::spy();

    expect(fn () => app(BachsService::class)->createConnectedAccount([
        'contact_email' => 'private.user@example.com',
    ], 'safe-validation-test'))->toThrow(RuntimeException::class);

    Log::shouldHaveReceived('warning')->withArgs(function ($message, $context) {
        return $message === 'Bachs API request was rejected.'
            && $context['operation'] === 'connected_accounts.create'
            && $context['provider_error_code'] === 'VALIDATION_ERROR'
            && $context['validation_errors'] === [[
                'field' => 'contact_email',
                'type' => 'invalid',
                'code' => 'email_not_persons_own',
            ]]
            && ! str_contains(json_encode($context), 'private.user@example.com');
    })->once();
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
