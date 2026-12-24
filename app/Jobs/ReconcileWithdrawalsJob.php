<?php

namespace App\Jobs;

use App\Models\Withdrawal;
use App\Services\BachsService;
use App\Services\WithdrawalService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ReconcileWithdrawalsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 5;
    public array $backoff = [60, 300, 900, 3600];

    public function handle(BachsService $bachs, WithdrawalService $withdrawals): void
    {
        // Sweep abandoned OTP requests so no legacy reservations linger.
        $withdrawals->expireStale(30);

        Withdrawal::with('payoutProfile:id,bachs_account_id')
            ->whereIn('status', [Withdrawal::SUBMITTING, Withdrawal::PROCESSING])
            ->where(function ($query) {
                $query->whereNull('last_reconciliation_at')
                    ->orWhere('last_reconciliation_at', '<=', now()->subMinutes(5));
            })
            ->limit(100)
            ->get()
            ->each(function (Withdrawal $withdrawal) use ($bachs, $withdrawals) {
                try {
                    $payout = null;
                    $connectedAccountId = $withdrawal->payoutProfile?->bachs_account_id ?: null;

                    if ($withdrawal->gateway_payout_id) {
                        $payout = $bachs->retrievePayout($withdrawal->gateway_payout_id, $connectedAccountId);
                    } elseif ($withdrawal->gateway_reference) {
                        // Timeout recovery: look up by stable gateway_reference before ever releasing funds.
                        $payout = $bachs->findPayoutByReference($withdrawal->gateway_reference, $connectedAccountId);
                        if ($payout) {
                            $foundId = (string) ($payout['payout_id'] ?? $payout['id'] ?? '');
                            if ($foundId !== '') {
                                $withdrawal->update([
                                    'gateway_payout_id' => $foundId,
                                    'status' => Withdrawal::PROCESSING,
                                    'processing_at' => $withdrawal->processing_at ?? now(),
                                ]);
                            }
                        }
                    }

                    if (! is_array($payout)) {
                        Log::warning('Withdrawal is stuck in submitting without a confirmed Bachs payout record.', [
                            'withdrawal_reference' => $withdrawal->internal_reference,
                            'gateway_reference' => $withdrawal->gateway_reference,
                            'status' => $withdrawal->status,
                        ]);
                        $withdrawal->update(['last_reconciliation_at' => now()]);
                        return;
                    }

                    $status = strtolower((string) ($payout['status'] ?? ''));
                    $reason = (string) ($payout['failure_reason'] ?? $payout['reason'] ?? 'Bachs payout '.$status.'.');

                    if ($status === 'paid') {
                        $withdrawals->markSuccessful($withdrawal, $status);
                    } elseif (in_array($status, ['returned', 'reversed'], true)) {
                        $withdrawals->markReversed($withdrawal, $reason, $status);
                    } elseif (in_array($status, ['failed', 'cancelled'], true)) {
                        $withdrawals->markFailed($withdrawal, $reason, $status);
                    } else {
                        $withdrawal->update([
                            'gateway_status' => $status !== '' ? $status : $withdrawal->gateway_status,
                            'last_reconciliation_at' => now(),
                        ]);
                    }
                } catch (\Throwable $e) {
                    Log::warning('Bachs withdrawal reconciliation failed.', [
                        'withdrawal_reference' => $withdrawal->internal_reference,
                        'gateway_payout_id' => $withdrawal->gateway_payout_id,
                        'exception_class' => $e::class,
                        'message' => $e->getMessage(),
                    ]);
                    $withdrawal->update(['last_reconciliation_at' => now()]);
                }
            });
    }
}
