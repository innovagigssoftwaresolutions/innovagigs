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

it('finalizes a successful payment once and creates one wallet credit and enrollment', function () {
    $user = User::factory()->create();
    $creatorUser = User::factory()->create(['role' => 'creator']);
    $creator = Creators::create([
        'user_id' => $creatorUser->id,
        'name' => 'Test Educator',
        'email' => $creatorUser->email,
        'balance' => 0,
    ]);
    $course = Course::create([
        'creator_id' => $creator->id,
        'name' => 'Test Course',
        'slug' => 'test-course',
        'description' => 'Test',
        'price' => 100,
        'price_ngn' => 100,
        'published' => true,
        'moderation_status' => Course::STATUS_PUBLISHED,
    ]);

    $payment = Payment::create([
        'user_id' => $user->id,
        'course_id' => $course->id,
        'creator_id' => $creator->id,
        'internal_reference' => 'CRS-DUPLICATE-TEST',
        'gateway_checkout_id' => null,
        'gateway_charge_id' => null,
        'status' => Payment::PENDING,
        'currency' => 'USD',
        'gross_amount' => '100.00',
        'commission_percentage' => '20.0000',
        'commission_amount' => '20.00',
        'educator_net' => '80.00',
    ]);

    $payload = [
        'id' => 'evt_payment_finalizer_test',
        'type' => 'collection.succeeded',
        'data' => [
            'charge_id' => 'ch_test',
            'checkout_id' => 'chk_test',
            'reference' => $payment->internal_reference,
            'status' => 'success',
            'amount' => '100.00',
            'currency' => 'USD',
            'settlement_amount' => '98.00',
            'settlement_currency' => 'USD',
            'processing_fee' => '2.00',
            'processing_fee_currency' => 'USD',
            'fee_bearer' => 'merchant',
        ],
    ];

    $event = PaymentWebhookEvent::create([
        'event_id' => $payload['id'],
        'event_type' => $payload['type'],
        'payload' => $payload,
        'signature_valid' => true,
        'received_at' => now(),
    ]);

    $job = new ProcessBachsWebhookJob($event->id);
    $job->handle(app(PaymentFinalizer::class));
    $job->handle(app(PaymentFinalizer::class));

    $payment->refresh();
    expect($payment->status)->toBe(Payment::SUCCESSFUL)
        ->and($payment->processing_fee)->toBe('2.00')
        ->and($payment->processing_fee_currency)->toBe('USD')
        ->and($payment->processing_fee_bearer)->toBe('merchant')
        ->and($payment->settlement_amount)->toBe('98.00')
        ->and($payment->settlement_currency)->toBe('USD')
        ->and($payment->commission_amount)->toBe('19.60')
        ->and($payment->educator_net)->toBe('78.40');

    expect(Wallet::where('creator_id', $creator->id)->where('currency', 'USD')->value('available_amount'))
        ->toBe('0.00')
        ->and(Wallet::where('creator_id', $creator->id)->where('currency', 'USD')->value('pending_amount'))
        ->toBe('78.40');
    expect(WalletLedgerEntry::where('source_type', Payment::class)->where('source_id', $payment->id)->count())
        ->toBe(1);
    expect(Enrollment::where('user_id', $user->id)->where('course_id', $course->id)->count())
        ->toBe(1);

    $payment->update(['earnings_available_at' => now()->subMinute()]);
    $finalizer = app(PaymentFinalizer::class);
    expect($finalizer->hasMaturedPendingEarnings())->toBeTrue()
        ->and($finalizer->releaseSettledEarnings([
            ['currency' => 'USD', 'available_balance' => '50.00'],
        ]))->toBe(0);

    expect(Wallet::where('creator_id', $creator->id)->where('currency', 'USD')->value('pending_amount'))
        ->toBe('78.40')
        ->and($finalizer->releaseSettledEarnings([
            ['currency' => 'USD', 'available_balance' => '78.40'],
        ]))->toBe(1);

    expect(Wallet::where('creator_id', $creator->id)->where('currency', 'USD')->value('available_amount'))
        ->toBe('78.40')
        ->and(Wallet::where('creator_id', $creator->id)->where('currency', 'USD')->value('pending_amount'))
        ->toBe('0.00')
        ->and($payment->fresh()->earnings_released_at)->not->toBeNull()
        ->and(WalletLedgerEntry::where('source_type', Payment::class)->where('source_id', $payment->id)->count())
        ->toBe(3);
});

it('marks a failed collection without enrolling the student or crediting the educator', function () {
    $user = User::factory()->create();
    $creatorUser = User::factory()->create(['role' => 'creator']);
    $creator = Creators::create([
        'user_id' => $creatorUser->id,
        'name' => 'Test Educator',
        'email' => $creatorUser->email,
        'balance' => 0,
    ]);
    $course = Course::create([
        'creator_id' => $creator->id,
        'name' => 'Failed Payment Course',
        'slug' => 'failed-payment-course',
        'description' => 'Test',
        'price' => 100,
        'price_ngn' => 100,
        'published' => true,
        'moderation_status' => Course::STATUS_PUBLISHED,
    ]);
    $payment = Payment::create([
        'user_id' => $user->id,
        'course_id' => $course->id,
        'creator_id' => $creator->id,
        'internal_reference' => 'CRS-FAILED-TEST',
        'gateway_checkout_id' => 'chk_failed_test',
        'status' => Payment::PENDING,
        'currency' => 'NGN',
        'gross_amount' => '100.00',
        'commission_percentage' => '20.0000',
    ]);
    $event = PaymentWebhookEvent::create([
        'event_id' => 'evt_failed_payment_test',
        'event_type' => 'collection.failed',
        'payload' => [
            'id' => 'evt_failed_payment_test',
            'type' => 'collection.failed',
            'data' => [
                'checkout_id' => 'chk_failed_test',
                'status' => 'failed',
                'reason' => 'Payment declined.',
            ],
        ],
        'signature_valid' => true,
        'received_at' => now(),
    ]);

    (new ProcessBachsWebhookJob($event->id))->handle(app(PaymentFinalizer::class));

    expect($payment->fresh()->status)->toBe(Payment::FAILED)
        ->and(Enrollment::where('user_id', $user->id)->where('course_id', $course->id)->exists())->toBeFalse()
        ->and(Wallet::where('creator_id', $creator->id)->exists())->toBeFalse()
        ->and(WalletLedgerEntry::where('source_type', Payment::class)->where('source_id', $payment->id)->exists())->toBeFalse();
});
