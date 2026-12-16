<?php

namespace App\Jobs;

use App\Models\Payment;
use App\Services\BachsService;
use App\Services\PaymentFinalizer;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ReconcilePaymentsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 5;

    public array $backoff = [60, 300, 900, 3600];

    public int $timeout = 30;

    public function handle(BachsService $bachs, PaymentFinalizer $finalizer): void
    {
        Payment::query()
            ->whereIn('status', [
                Payment::INITIATED,
                Payment::PENDING,
                Payment::PROCESSING,
                Payment::REQUIRES_VERIFICATION,
            ])
            ->whereNotNull('gateway_checkout_id')
            ->where(function ($query) {
                $query->whereNull('last_reconciliation_at')
                    ->orWhere('last_reconciliation_at', '<=', now()->subMinutes(5));
            })
            ->limit(100)
            ->get()
            ->each(function (Payment $payment) use ($bachs) {
                try {
                    $checkout = $bachs->retrieveCheckout($payment->gateway_checkout_id);
                    $status = strtolower((string) ($checkout['status'] ?? ''));
                    $charge = $checkout['charge'] ?? null;
                    $chargeStatus = strtolower((string) ($charge['status'] ?? ''));

                    if (in_array($chargeStatus, ['succeeded', 'accepted', 'overpaid'], true)
                        || strtolower((string) ($checkout['payment_status'] ?? '')) === 'succeeded') {
                        $payment->update([
                            'status' => Payment::REQUIRES_VERIFICATION,
                            'last_reconciliation_at' => now(),
                        ]);
                    } elseif (in_array($status, ['expired', 'cancelled'], true)
                        || in_array($chargeStatus, ['failed', 'incomplete'], true)) {
                        $finalizer->markFailed(
                            $payment,
                            $checkout,
                            $chargeStatus ?: $status,
                            (string) ($charge['substatus'] ?? '')
                        );
                    } else {
                        $payment->update([
                            'status' => Payment::PROCESSING,
                            'last_reconciliation_at' => now(),
                        ]);
                    }
                } catch (\Throwable $e) {
                    Log::warning('Bachs payment reconciliation failed.', [
                        'payment_reference' => $payment->internal_reference,
                        'exception_class' => $e::class,
                        'message' => $e->getMessage(),
                    ]);
                    $payment->update([
                        'status' => Payment::REQUIRES_VERIFICATION,
                        'failure_reason' => null,
                        'last_reconciliation_at' => now(),
                    ]);
                }
            });

        if ($finalizer->hasMaturedPendingEarnings()) {
            try {
                $balanceResponse = $bachs->retrieveBalances();
                $finalizer->releaseSettledEarnings($balanceResponse['balances']);
            } catch (\Throwable $e) {
                Log::warning('Bachs available-balance reconciliation failed.', [
                    'exception_class' => $e::class,
                    'message' => $e->getMessage(),
                ]);
            }
        }
    }
}
