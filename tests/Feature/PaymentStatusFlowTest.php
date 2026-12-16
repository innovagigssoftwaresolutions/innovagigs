<?php

use App\Jobs\ProcessBachsWebhookJob;
use App\Models\Course;
use App\Models\Creators;
use App\Models\Enrollment;
use App\Models\Payment;
use App\Models\PaymentWebhookEvent;
use App\Models\User;
use App\Models\Wallet;
use App\Models\WalletLedgerEntry;
use App\Services\PaymentFinalizer;
use Illuminate\Support\Facades\Http;

function paymentReturnFixture(string $reference, string $checkoutId): array
{
    $student = User::factory()->create();
    $creatorUser = User::factory()->create(['role' => 'creator']);
    $creator = Creators::create([
        'user_id' => $creatorUser->id,
        'name' => 'French Educator',
        'email' => $creatorUser->email,
        'balance' => 0,
    ]);
    $course = Course::create([
        'creator_id' => $creator->id,
        'name' => 'French for Beginners: Speak, Read and Understand French',
        'slug' => 'french-payment-return-test-'.strtolower($reference),
        'description' => 'A beginner French course.',
        'price' => 5000,
        'price_ngn' => 5000,
        'price_usd' => 3,
        'published' => true,
        'moderation_status' => Course::STATUS_PUBLISHED,
    ]);
    $payment = Payment::create([
        'user_id' => $student->id,
        'course_id' => $course->id,
        'creator_id' => $creator->id,
        'internal_reference' => $reference,
        'gateway_checkout_id' => $checkoutId,
        'gateway_environment' => 'sandbox',
        'status' => Payment::PENDING,
        'currency' => 'NGN',
        'gross_amount' => '5000.00',
        'commission_percentage' => '20.0000',
    ]);

    return [$student, $creatorUser, $creator, $course, $payment];
}

function processSuccessfulReturnWebhook(Payment $payment): void
{
    $payload = [
        'id' => 'evt_'.$payment->internal_reference,
        'type' => 'collection.succeeded',
        'created_at' => now()->toIso8601String(),
        'data' => [
            'charge_id' => 'ch_'.$payment->internal_reference,
            'checkout_id' => $payment->gateway_checkout_id,
            'reference' => $payment->internal_reference,
            'status' => 'success',
            'amount' => '5000.00',
            'currency' => 'NGN',
            'settlement_amount' => '4950.00',
            'settlement_currency' => 'NGN',
            'processing_fee' => '50.00',
            'processing_fee_currency' => 'NGN',
            'fee_bearer' => 'merchant',
            'customer' => ['email' => $payment->user->email, 'name' => $payment->user->name],
        ],
    ];
    $event = PaymentWebhookEvent::firstOrCreate(
        ['event_id' => $payload['id']],
        [
            'event_type' => $payload['type'],
            'payload' => $payload,
            'signature_valid' => true,
            'received_at' => now(),
        ]
    );

    (new ProcessBachsWebhookJob($event->id))->handle(app(PaymentFinalizer::class));
}

function configureSandboxCheckoutStatus(): void
{
    config([
        'bachs.env' => 'sandbox',
        'bachs.base_url' => 'https://sandbox-api.bachs.io',
        'bachs.api_key' => 'sk_sandbox_test_key',
        'bachs.request_timeout' => 30,
        'bachs.connect_timeout' => 10,
    ]);
}

it('keeps a successful provider return pending until the authenticated webhook provides settlement details', function () {
    configureSandboxCheckoutStatus();
    [$student, , $creator, $course, $payment] = paymentReturnFixture('CRS-RETURN-PENDING', 'chk_return_pending');
    Http::fake([
        'sandbox-api.bachs.io/v1/checkout-sessions/chk_return_pending' => Http::response([
            'checkout_id' => 'chk_return_pending',
            'status' => 'completed',
            'payment_status' => 'succeeded',
            'charge' => [
                'status' => 'succeeded',
                'amount' => '5000.00',
                'currency' => 'NGN',
            ],
        ], 200),
    ]);

    $this->actingAs($student)
        ->get(route('payment.success', ['payment' => $payment->internal_reference]))
        ->assertOk()
        ->assertViewHas('state', 'pending')
        ->assertSee('Your payment is being checked.')
        ->assertSee('Please do not pay again');

    expect($payment->fresh()->status)->toBe(Payment::REQUIRES_VERIFICATION)
        ->and(Enrollment::where('user_id', $student->id)->where('course_id', $course->id)->exists())->toBeFalse()
        ->and(Wallet::where('creator_id', $creator->id)->exists())->toBeFalse()
        ->and(WalletLedgerEntry::where('source_type', Payment::class)->where('source_id', $payment->id)->exists())->toBeFalse();

    $payment->update(['last_reconciliation_at' => now()->subMinute()]);
    $this->actingAs($student)
        ->getJson(route('payment.status', ['payment' => $payment->internal_reference]))
        ->assertOk()
        ->assertJson(['state' => 'pending']);

    expect(Enrollment::where('user_id', $student->id)->where('course_id', $course->id)->exists())->toBeFalse()
        ->and(Wallet::where('creator_id', $creator->id)->exists())->toBeFalse();
});

it('shows verified success and exposes one sandbox sale to the educator after webhook finalization', function () {
    [$student, $creatorUser, $creator, $course, $payment] = paymentReturnFixture('CRS-RETURN-VERIFIED', 'chk_return_verified');
    processSuccessfulReturnWebhook($payment);

    expect($payment->fresh()->status)->toBe(Payment::SUCCESSFUL)
        ->and(Enrollment::where('user_id', $student->id)->where('course_id', $course->id)->count())->toBe(1)
        ->and(Wallet::where('creator_id', $creator->id)->where('currency', 'NGN')->value('pending_amount'))->toBe('3960.00')
        ->and(WalletLedgerEntry::where('source_type', Payment::class)->where('source_id', $payment->id)->count())->toBe(1);

    $this->actingAs($student)
        ->get(route('payment.success', ['payment' => $payment->internal_reference]))
        ->assertOk()
        ->assertViewHas('state', 'success')
        ->assertSee('Payment successful!')
        ->assertSee($course->name)
        ->assertSee('Start Learning')
        ->assertSee('₦5,000.00');

    $this->actingAs($creatorUser)
        ->get(route('creator.purchases'))
        ->assertOk()
        ->assertSee($course->name)
        ->assertSee($student->email)
        ->assertSee('₦5,000.00 NGN')
        ->assertSee('₦50.00 NGN')
        ->assertSee('₦990.00 NGN')
        ->assertSee('₦3,960.00 NGN')
        ->assertSee('Sandbox');

    processSuccessfulReturnWebhook($payment);
    $this->actingAs($student)
        ->get(route('payment.success', ['payment' => $payment->internal_reference]))
        ->assertOk()
        ->assertViewHas('state', 'success');

    expect(Enrollment::where('user_id', $student->id)->where('course_id', $course->id)->count())->toBe(1)
        ->and(WalletLedgerEntry::where('source_type', Payment::class)->where('source_id', $payment->id)->count())->toBe(1)
        ->and(Wallet::where('creator_id', $creator->id)->where('currency', 'NGN')->value('pending_amount'))->toBe('3960.00');
});

it('renders provider-confirmed cancellations and failures with a safe retry and no course access', function () {
    configureSandboxCheckoutStatus();
    [$student, , $creator, $course, $cancelled] = paymentReturnFixture('CRS-RETURN-CANCELLED', 'chk_return_cancelled');
    [, , , , $failed] = paymentReturnFixture('CRS-RETURN-FAILED', 'chk_return_failed');
    Http::fake(function ($request) {
        if (str_ends_with($request->url(), '/chk_return_cancelled')) {
            return Http::response([
                'checkout_id' => 'chk_return_cancelled',
                'status' => 'cancelled',
                'payment_status' => 'cancelled',
            ], 200);
        }

        return Http::response([
            'checkout_id' => 'chk_return_failed',
            'status' => 'completed',
            'payment_status' => 'failed',
            'charge' => ['status' => 'failed', 'failure_message' => 'Declined'],
        ], 200);
    });

    $this->actingAs($student)
        ->get(route('payment.cancel', ['payment' => $cancelled->internal_reference]))
        ->assertOk()
        ->assertSee('Checkout cancelled')
        ->assertSee('Try Again');

    $this->actingAs($failed->user)
        ->get(route('payment.success', ['payment' => $failed->internal_reference]))
        ->assertOk()
        ->assertSee('Payment could not be confirmed')
        ->assertSee('Try Again');

    expect($cancelled->fresh()->status)->toBe(Payment::CANCELLED)
        ->and($failed->fresh()->status)->toBe(Payment::FAILED)
        ->and(Enrollment::whereIn('course_id', [$course->id, $failed->course_id])->count())->toBe(0)
        ->and(Wallet::where('creator_id', $creator->id)->exists())->toBeFalse();
});
