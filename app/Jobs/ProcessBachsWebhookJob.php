<?php

namespace App\Jobs;

use App\Models\Payment;
use App\Models\PaymentWebhookEvent;
use App\Services\PaymentFinalizer;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class ProcessBachsWebhookJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 8;

    public array $backoff = [30, 60, 120, 300, 600, 1800, 3600];

    public int $timeout = 30;

    public function __construct(public int $eventId) {}

    public function handle(PaymentFinalizer $finalizer): void
    {
        $event = PaymentWebhookEvent::findOrFail($this->eventId);
        if (! $event->signature_valid || $event->processed_at) {
            return;
        }

        $payload = $event->payload;
        $data = $payload['data'] ?? $payload;

        $checkoutId = (string) ($data['checkout_id'] ?? '');
        $payment = $checkoutId
            ? Payment::where('gateway_checkout_id', $checkoutId)->first()
            : null;

        if (! $payment && ! empty($data['reference'])) {
            $payment = Payment::where('internal_reference', (string) $data['reference'])->first();
        }

        if ($payment && $checkoutId !== '' && $payment->gateway_checkout_id
            && $payment->gateway_checkout_id !== $checkoutId) {
            $payment = null;
        }

        if (! $payment) {
            $event->update([
                'last_error' => 'No local payment matched this webhook.',
                'processing_attempts' => $event->processing_attempts + 1,
            ]);
            throw new \RuntimeException('Webhook referenced an unknown payment.');
        }

        $status = strtoupper((string) ($data['status'] ?? $payload['status'] ?? ''));
        if ($event->event_type === 'collection.succeeded' || in_array($status, ['SUCCEEDED', 'ACCEPTED', 'OVERPAID'], true)) {
            $finalizer->finalizeSuccessful($payment, $payload);
        } elseif (in_array($event->event_type, ['collection.failed', 'checkout.expired'], true)) {
            $substatus = strtolower((string) ($data['substatus'] ?? $data['status'] ?? 'failed'));
            $finalizer->markFailed($payment, $payload, $substatus, (string) ($data['reason'] ?? ''));
        } elseif ($event->event_type === 'checkout.completed') {
            $paymentStatus = strtolower((string) ($data['payment_status'] ?? ''));
            if ($paymentStatus === 'paid') {
                $finalizer->finalizeSuccessful($payment, $payload);
            }
        }

        $event->update([
            'processed_at' => now(),
            'processing_attempts' => $event->processing_attempts + 1,
            'last_error' => null,
        ]);
    }

    public function failed(\Throwable $exception): void
    {
        if ($event = PaymentWebhookEvent::find($this->eventId)) {
            $event->update([
                'processing_attempts' => $event->processing_attempts + 1,
                'last_error' => $exception->getMessage(),
            ]);
        }
    }
}
