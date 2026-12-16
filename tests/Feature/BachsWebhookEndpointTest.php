<?php

use App\Jobs\ProcessBachsWebhookJob;
use App\Models\Enrollment;
use App\Models\Payment;
use App\Models\PaymentWebhookEvent;
use App\Models\Wallet;
use App\Services\PaymentFinalizer;
use Illuminate\Support\Facades\Queue;

it('rejects unauthenticated webhook requests without requiring a session or CSRF token', function () {
    config(['bachs.webhook_secret' => 'test-webhook-secret']);

    $response = $this->postJson('/webhooks/bachs', [
        'id' => 'evt_bad_signature',
        'type' => 'collection.succeeded',
        'data' => [],
    ]);

    $response->assertStatus(400);
});

it('authenticates, persists, and queues a signed Bachs event', function () {
    Queue::fake();
    config(['bachs.webhook_secret' => 'test-webhook-secret']);

    $body = json_encode([
        'id' => 'evt_test_signed',
        'type' => 'collection.succeeded',
        'data' => ['checkout_id' => 'chk_test_signed'],
    ], JSON_THROW_ON_ERROR);
    $timestamp = (string) time();
    $signature = hash_hmac('sha256', $timestamp.'.'.$body, 'test-webhook-secret');

    $response = $this->call('POST', '/webhooks/bachs', [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_X_BACHS_TIMESTAMP' => $timestamp,
        'HTTP_X_BACHS_SIGNATURE_V2' => 't='.$timestamp.',v1='.$signature,
    ], $body);

    $response->assertOk()->assertJson(['received' => true]);
    $event = PaymentWebhookEvent::where('event_id', 'evt_test_signed')->firstOrFail();
    expect($event->signature_valid)->toBeTrue();
    Queue::assertPushed(ProcessBachsWebhookJob::class);
});

it('rejects a v2 signature whose embedded timestamp does not match the timestamp header', function () {
    config(['bachs.webhook_secret' => 'test-webhook-secret']);

    $body = json_encode(['id' => 'evt_timestamp_mismatch', 'type' => 'collection.succeeded'], JSON_THROW_ON_ERROR);
    $timestamp = (string) time();
    $signature = hash_hmac('sha256', $timestamp.'.'.$body, 'test-webhook-secret');

    $response = $this->call('POST', '/webhooks/bachs', [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_X_BACHS_TIMESTAMP' => $timestamp,
        'HTTP_X_BACHS_SIGNATURE_V2' => 't='.(string) ((int) $timestamp - 1).',v1='.$signature,
    ], $body);

    $response->assertStatus(400);
    expect(PaymentWebhookEvent::where('event_id', 'evt_timestamp_mismatch')->exists())->toBeFalse();
});

it('does not fulfill a successful collection event without a matching payment', function () {
    $payload = [
        'id' => 'evt_unmatched_checkout_test',
        'type' => 'collection.succeeded',
        'data' => [
            'checkout_id' => 'chk_unmatched_test',
            'reference' => 'CRS-UNMATCHED-TEST',
            'status' => 'success',
            'amount' => '2500.00',
            'currency' => 'NGN',
            'processing_fee' => '25.00',
            'processing_fee_currency' => 'NGN',
        ],
    ];

    $event = PaymentWebhookEvent::create([
        'event_id' => $payload['id'],
        'event_type' => $payload['type'],
        'payload' => $payload,
        'signature_valid' => true,
        'received_at' => now(),
    ]);

    expect(fn () => (new ProcessBachsWebhookJob($event->id))->handle(app(PaymentFinalizer::class)))
        ->toThrow(RuntimeException::class, 'Webhook referenced an unknown payment.');

    expect(Payment::count())->toBe(0)
        ->and(Enrollment::count())->toBe(0)
        ->and(Wallet::count())->toBe(0);
});
