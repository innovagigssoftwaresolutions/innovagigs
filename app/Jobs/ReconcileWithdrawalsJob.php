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

class ReconcileWithdrawalsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 5;
    public array $backoff = [60, 300, 900, 3600];

    public function handle(BachsService $bachs, WithdrawalService $withdrawals): void
    {
        Withdrawal::where('status', Withdrawal::PROCESSING)
            ->whereNotNull('gateway_payout_id')
            ->where(function ($query) {
                $query->whereNull('last_reconciliation_at')
                    ->orWhere('last_reconciliation_at', '<=', now()->subMinutes(5));
            })
            ->limit(100)
            ->get()
            ->each(function (Withdrawal $withdrawal) use ($bachs) {
                try {
                    $payout = $bachs->retrievePayout($withdrawal->gateway_payout_id);
                    $status = strtolower((string) ($payout['status'] ?? ''));

                    if ($status === 'paid') {
                        $withdrawal->update([
                            'status' => Withdrawal::SUCCESSFUL,
                            'successful_at' => now(),
                            'last_reconciliation_at' => now(),
                        ]);
                    } elseif ($status === 'failed') {
                        app(WithdrawalService::class)->markFailed(
                            $withdrawal,
                            (string) ($payout['failure_reason'] ?? 'Bachs payout failed.')
                        );
                    } else {
                        $withdrawal->update(['last_reconciliation_at' => now()]);
                    }
                } catch (\Throwable) {
                    $withdrawal->update(['last_reconciliation_at' => now()]);
                }
            });
    }
}
