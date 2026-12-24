<?php

namespace App\Jobs;

use App\Models\CreatorBachsAccount;
use App\Models\Payment;
use App\Models\PaymentWebhookEvent;
use App\Models\Withdrawal;
use App\Services\BachsKycService;
use App\Services\PaymentFinalizer;
use App\Services\WithdrawalService;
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

    public function handle(
        PaymentFinalizer $finalizer,
        ?WithdrawalService $withdrawals = null,
        ?BachsKycService $kycService = null
    ): void {
        $event = PaymentWebhookEvent::findOrFail($this->eventId);
        if (! $event->signature_valid || $event->processed_at) {
            return;
        }

        if (str_starts_with($event->event_type, 'payout_destination.')) {
            $this->handlePayoutDestinationEvent($event, $kycService ?? app(BachsKycService::class));
            return;
        }

        if (str_starts_with($event->event_type, 'payout.')) {
            $this->handlePayoutEvent($event, $withdrawals ?? app(WithdrawalService::class));
            return;
        }

        if (str_starts_with($event->event_type, 'account.')
            || str_starts_with($event->event_type, 'capability.')
            || str_starts_with($event->event_type, 'person.')
            || str_starts_with($event->event_type, 'identity.')) {
            $this->handleConnectAccountEvent($event, $kycService ?? app(BachsKycService::class));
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

    private function handlePayoutEvent(PaymentWebhookEvent $event, WithdrawalService $withdrawals): void
    {
        $payload = $event->payload;
        $data = $payload['data']['object'] ?? $payload['data'] ?? $payload;

        $payoutId = (string) ($data['payout_id'] ?? $data['id'] ?? '');
        $reference = (string) ($data['reference'] ?? '');

        $withdrawal = null;
        if ($payoutId !== '') {
            $withdrawal = Withdrawal::where('gateway_payout_id', $payoutId)->first();
        }
        if (! $withdrawal && $reference !== '') {
            $withdrawal = Withdrawal::where('gateway_reference', $reference)->first();
        }

        // Prevent cross-matching if a payout ID is already bound to a different record.
        if ($withdrawal && $payoutId !== '' && $withdrawal->gateway_payout_id
            && $withdrawal->gateway_payout_id !== $payoutId) {
            $withdrawal = null;
        }

        if (! $withdrawal) {
            $event->update([
                'last_error' => 'No local withdrawal matched this payout webhook.',
                'processing_attempts' => $event->processing_attempts + 1,
            ]);
            throw new \RuntimeException('Webhook referenced an unknown withdrawal payout.');
        }

        if ($payoutId !== '' && ! $withdrawal->gateway_payout_id) {
            $withdrawal->update(['gateway_payout_id' => $payoutId]);
        }

        $status = strtolower((string) ($data['status'] ?? ''));
        $reason = (string) ($data['failure_reason'] ?? $data['reason'] ?? 'Bachs payout '.$status.'.');

        if ($event->event_type === 'payout.paid' || $status === 'paid') {
            $withdrawals->markSuccessful($withdrawal, $status ?: 'paid');
        } elseif (in_array($event->event_type, ['payout.returned', 'payout.reversed'], true)
            || in_array($status, ['returned', 'reversed'], true)) {
            $withdrawals->markReversed($withdrawal, $reason, $status ?: 'reversed');
        } elseif (in_array($event->event_type, ['payout.failed', 'payout.cancelled'], true)
            || in_array($status, ['failed', 'cancelled'], true)) {
            $withdrawals->markFailed($withdrawal, $reason, $status ?: 'failed');
        } else {
            $withdrawal->update([
                'gateway_status' => $status !== '' ? $status : $withdrawal->gateway_status,
                'last_reconciliation_at' => now(),
            ]);
        }

        $event->update([
            'processed_at' => now(),
            'processing_attempts' => $event->processing_attempts + 1,
            'last_error' => null,
        ]);
    }

    private function handleConnectAccountEvent(PaymentWebhookEvent $event, BachsKycService $kycService): void
    {
        $payload = $event->payload;
        $data = $payload['data']['object'] ?? $payload['data'] ?? $payload;
        $accountId = (string) (
            $payload['account']
            ?? $payload['organization_id']
            ?? $data['account_id']
            ?? (str_starts_with($event->event_type, 'account.') ? ($data['id'] ?? '') : '')
        );

        if ($accountId === '') {
            $event->update([
                'last_error' => 'No connected account ID present in Connect webhook.',
                'processing_attempts' => $event->processing_attempts + 1,
            ]);
            throw new \RuntimeException('Connect webhook missing connected account ID.');
        }

        $account = CreatorBachsAccount::with('creator')->where('account_id', $accountId)->first();
        if (! $account || ! $account->creator) {
            $event->update([
                'processed_at' => now(),
                'processing_attempts' => $event->processing_attempts + 1,
                'last_error' => 'Ignored Connect webhook for unrecognized local account.',
            ]);
            return;
        }

        // For account.updated with full object, sync directly; for capability/person/identity events,
        // pass the payload if it carries status or fetch authoritative state from Bachs.
        $remotePayload = str_starts_with($event->event_type, 'account.') && is_array($data)
            ? $data
            : (isset($data['verification_status']) || isset($data['verification']) ? $data : null);

        $kycService->syncAccountStatus($account->creator, $remotePayload);

        $event->update([
            'processed_at' => now(),
            'processing_attempts' => $event->processing_attempts + 1,
            'last_error' => null,
        ]);
    }

    private function handlePayoutDestinationEvent(PaymentWebhookEvent $event, BachsKycService $kycService): void
    {
        $payload = $event->payload;
        $data = $payload['data']['object'] ?? $payload['data'] ?? $payload;
        $accountId = (string) ($payload['account'] ?? $payload['organization_id'] ?? $data['account_id'] ?? '');

        if (! is_array($data)) {
            throw new \RuntimeException('Invalid payout destination webhook payload.');
        }

        // Ensure event-specific status fallback if payload omits status.
        if (empty($data['status'])) {
            if ($event->event_type === 'payout_destination.approved') {
                $data['status'] = 'approved';
                $data['is_usable'] = true;
            } elseif (in_array($event->event_type, ['payout_destination.rejected', 'payout_destination.disabled'], true)) {
                $data['status'] = str_replace('payout_destination.', '', $event->event_type);
                $data['is_usable'] = false;
            }
        }

        $kycService->syncPayoutDestinationFromWebhook($data, $accountId !== '' ? $accountId : null);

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
