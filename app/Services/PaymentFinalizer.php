<?php

namespace App\Services;

use App\Models\Creators;
use App\Models\Enrollment;
use App\Models\Payment;
use App\Models\Wallet;
use App\Models\WalletLedgerEntry;
use App\Models\Withdrawal;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class PaymentFinalizer
{
    public function finalizeSuccessful(Payment $payment, array $payload): void
    {
        DB::transaction(function () use ($payment, $payload) {
            $payment = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();
            if ($payment->isSuccessful()) {
                return;
            }

            $data = $payload['data'] ?? $payload;
            if (isset($payload['charge']) && is_array($payload['charge'])) {
                $data = array_merge($payload, $payload['charge']);
            }
            $checkoutId = (string) ($data['checkout_id'] ?? $payload['checkout_id'] ?? '');
            $amount = (string) ($data['amount'] ?? $payload['amount'] ?? '');
            $currency = strtoupper((string) ($data['currency'] ?? $payload['currency'] ?? ''));
            $chargeId = (string) ($data['charge_id'] ?? $data['id'] ?? $payload['charge_id'] ?? '');
            $feeValue = $data['processing_fee']
                ?? $data['fees']['amount']
                ?? $payload['processing_fee']
                ?? $payload['fees']['amount']
                ?? null;
            if (! is_numeric($feeValue) || bccomp((string) $feeValue, '0', 2) < 0) {
                throw new RuntimeException('Verified payment contained an invalid processing fee.');
            }
            $fee = bcadd((string) $feeValue, '0', 2);
            $feeCurrency = strtoupper((string) (
                $data['processing_fee_currency']
                ?? $data['fees']['currency']
                ?? $payload['processing_fee_currency']
                ?? $payload['fees']['currency']
                ?? ''
            ));
            $feeBearer = strtolower((string) ($data['fee_bearer'] ?? $payload['fee_bearer'] ?? ''));
            $settlementValue = $data['settlement_amount'] ?? $payload['settlement_amount'] ?? null;
            $settlementCurrency = strtoupper((string) (
                $data['settlement_currency'] ?? $payload['settlement_currency'] ?? ''
            ));

            if (! is_numeric($amount) || ! is_numeric($settlementValue)) {
                throw new RuntimeException('Verified payment is missing its final charged or settlement amount.');
            }
            if (! preg_match('/^[A-Z]{3}$/', $currency)
                || ! preg_match('/^[A-Z]{3}$/', $feeCurrency)
                || ! preg_match('/^[A-Z]{3}$/', $settlementCurrency)
                || ! in_array($feeBearer, ['customer', 'merchant'], true)) {
                throw new RuntimeException('Verified payment contained incomplete settlement details.');
            }

            $settlementAmount = bcadd((string) $settlementValue, '0', 2);
            if (bccomp($settlementAmount, '0', 2) < 0) {
                throw new RuntimeException('Verified payment contained an invalid settlement amount.');
            }

            $chargedAmountMatchesPrice = bccomp($amount, $payment->gross_amount, 2) === 0;
            if (! $chargedAmountMatchesPrice
                && $feeBearer === 'customer'
                && $currency === $payment->currency
                && $feeCurrency === $currency
                && bccomp(bcsub($amount, $fee, 2), $payment->gross_amount, 2) === 0) {
                $chargedAmountMatchesPrice = true;
            }
            if (! $chargedAmountMatchesPrice) {
                throw new RuntimeException('Verified payment amount did not match the stored course price.');
            }
            if ($currency !== $payment->currency) {
                throw new RuntimeException('Verified payment currency did not match the stored payment currency.');
            }
            if ($currency === $settlementCurrency && $feeCurrency === $settlementCurrency
                && bccomp(bcadd($settlementAmount, $fee, 2), $amount, 2) !== 0) {
                throw new RuntimeException('Verified settlement amount and processing fee did not reconcile to the charge.');
            }

            $commissionPercentage = (string) $payment->commission_percentage;
            if (! is_numeric($commissionPercentage) || (float) $commissionPercentage < 0 || (float) $commissionPercentage > 100) {
                throw new RuntimeException('The payment contains an invalid commission snapshot.');
            }

            // Decision #7 (F-14): Never silently convert currencies or credit NGN to a non-Nigerian creator.
            $creator = Creators::query()->find($payment->creator_id);
            $crossCurrency = $settlementCurrency !== $currency;
            $ngnForNonNigerian = $settlementCurrency === 'NGN' && $creator && ! $creator->isNigerian();
            if ($crossCurrency || $ngnForNonNigerian) {
                $reason = $crossCurrency
                    ? "Settlement currency ({$settlementCurrency}) differs from charge currency ({$currency}); held for manual verification."
                    : 'NGN settlement received for a non-Nigerian educator; held for manual verification.';

                $payment->update([
                    'gateway_checkout_id' => $checkoutId ?: $payment->gateway_checkout_id,
                    'gateway_charge_id' => $chargeId ?: $payment->gateway_charge_id,
                    'gateway_transaction_reference' => $chargeId ?: $payment->gateway_transaction_reference,
                    'gateway_payload' => $payload,
                    'status' => Payment::REQUIRES_VERIFICATION,
                    'processing_fee' => $fee,
                    'processing_fee_currency' => $feeCurrency,
                    'processing_fee_bearer' => $feeBearer,
                    'actual_collected_amount' => $amount,
                    'settlement_amount' => $settlementAmount,
                    'settlement_currency' => $settlementCurrency,
                    'failure_reason' => $reason,
                    'last_reconciliation_at' => now(),
                ]);

                return;
            }

            $commissionAmount = $this->percentageAmount($settlementAmount, $commissionPercentage);
            $educatorNet = bcsub($settlementAmount, $commissionAmount, 2);

            $wallet = Wallet::where('creator_id', $payment->creator_id)
                ->where('currency', $settlementCurrency)
                ->lockForUpdate()
                ->firstOrCreate(
                    ['creator_id' => $payment->creator_id, 'currency' => $settlementCurrency],
                    ['available_amount' => '0.00', 'pending_amount' => '0.00']
                );

            $pendingBefore = (string) $wallet->pending_amount;
            $pendingAfter = bcadd($pendingBefore, $educatorNet, 2);

            $wallet->update(['pending_amount' => $pendingAfter]);

            WalletLedgerEntry::create([
                'creator_id' => $payment->creator_id,
                'currency' => $settlementCurrency,
                'entry_type' => 'payment_pending_credit',
                'amount' => $educatorNet,
                'balance_before' => $pendingBefore,
                'balance_after' => $pendingAfter,
                'source_type' => Payment::class,
                'source_id' => $payment->id,
                'reason' => 'Verified course-sale earnings awaiting settlement',
            ]);

            Enrollment::firstOrCreate(
                ['user_id' => $payment->user_id, 'course_id' => $payment->course_id],
                [
                    'purchased_at' => now(),
                    'price_paid' => $payment->gross_amount,
                    'active' => true,
                    'payment_id' => $payment->id,
                ]
            );

            $payment->update([
                'gateway_checkout_id' => $checkoutId ?: $payment->gateway_checkout_id,
                'gateway_charge_id' => $chargeId ?: $payment->gateway_charge_id,
                'gateway_transaction_reference' => $chargeId ?: $payment->gateway_transaction_reference,
                'gateway_payload' => $payload,
                'status' => Payment::SUCCESSFUL,
                'processing_fee' => $fee,
                'processing_fee_currency' => $feeCurrency,
                'processing_fee_bearer' => $feeBearer,
                'commission_amount' => $commissionAmount,
                'educator_net' => $educatorNet,
                'actual_collected_amount' => $amount,
                'settlement_amount' => $settlementAmount,
                'settlement_currency' => $settlementCurrency,
                'earnings_available_at' => $this->earningsAvailableAt($currency, (int) $payment->creator_id),
                'verified_at' => now(),
                'succeeded_at' => now(),
                'last_reconciliation_at' => now(),
                'failure_reason' => null,
            ]);
        });

        Cache::forget('creator:dashboard:'.$payment->creator_id);
        Cache::forget('admin:dashboard:v2');
    }

    private function percentageAmount(string $amount, string $percentage): string
    {
        $value = bcmul($amount, bcdiv($percentage, '100', 8), 8);

        return bcadd($value, '0.005', 2);
    }

    private function earningsAvailableAt(string $currency, int $creatorId): CarbonImmutable
    {
        $now = CarbonImmutable::now('UTC');
        $availableAt = $currency === 'NGN'
            ? $now
            : $now->addDays(2)->setTime(9, 0);

        if ($currency !== 'NGN' && $availableAt->isWeekend()) {
            $availableAt = $availableAt->next(Carbon::MONDAY)->setTime(9, 0);
        }

        // Rolling settlement hold for new educators (< 3 successful payouts) to absorb
        // stolen-card chargebacks and refund requests before first payouts.
        $holdDays = \App\Support\FinancialSettings::newEducatorHoldDays();
        if ($holdDays > 0) {
            $completedPayouts = Withdrawal::where('creator_id', $creatorId)
                ->where('status', Withdrawal::SUCCESSFUL)
                ->count();

            if ($completedPayouts < 3) {
                $holdUntil = $now->addDays($holdDays);
                if ($holdUntil->gt($availableAt)) {
                    $availableAt = $holdUntil;
                }
            }
        }

        return $availableAt;
    }

    public function hasMaturedPendingEarnings(): bool
    {
        return Payment::query()
            ->where('status', Payment::SUCCESSFUL)
            ->whereNotNull('earnings_available_at')
            ->where('earnings_available_at', '<=', now())
            ->whereNull('earnings_released_at')
            ->exists();
    }

    public function releaseSettledEarnings(array $balances): int
    {
        $availableByCurrency = [];
        foreach ($balances as $balance) {
            if (! is_array($balance)
                || ! is_string($balance['currency'] ?? null)
                || ! is_numeric($balance['available_balance'] ?? null)) {
                throw new RuntimeException('Bachs returned an invalid currency balance.');
            }

            $currency = strtoupper($balance['currency']);
            if (! preg_match('/^[A-Z]{3}$/', $currency)
                || bccomp((string) $balance['available_balance'], '0', 2) < 0) {
                throw new RuntimeException('Bachs returned an invalid available balance.');
            }

            $availableByCurrency[$currency] = bcadd((string) $balance['available_balance'], '0', 2);
        }

        $payments = Payment::query()
            ->where('status', Payment::SUCCESSFUL)
            ->whereNotNull('earnings_available_at')
            ->where('earnings_available_at', '<=', now())
            ->whereNull('earnings_released_at')
            ->orderBy('earnings_available_at')
            ->orderBy('id')
            ->get();

        $released = 0;
        foreach ($payments->groupBy('settlement_currency') as $currency => $currencyPayments) {
            if (! isset($availableByCurrency[$currency])) {
                continue;
            }

            $released += DB::transaction(function () use ($currency, $currencyPayments, $availableByCurrency) {
                $wallets = Wallet::query()
                    ->where('currency', $currency)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('creator_id');

                $availableLiabilities = '0.00';
                foreach ($wallets as $wallet) {
                    $availableLiabilities = bcadd($availableLiabilities, (string) $wallet->available_amount, 2);
                }

                $withdrawalLiabilities = Withdrawal::query()
                    ->where('currency', $currency)
                    ->whereIn('status', Withdrawal::RESERVED_STATUSES)
                    ->get(['total_debited'])
                    ->reduce(fn (string $total, Withdrawal $withdrawal) => bcadd($total, (string) $withdrawal->total_debited, 2), '0.00');

                $headroom = bcsub(
                    bcsub($availableByCurrency[$currency], $availableLiabilities, 2),
                    $withdrawalLiabilities,
                    2
                );
                if (bccomp($headroom, '0', 2) <= 0) {
                    return 0;
                }

                $candidatePayments = Payment::query()
                    ->whereIn('id', $currencyPayments->pluck('id'))
                    ->where('status', Payment::SUCCESSFUL)
                    ->whereNull('earnings_released_at')
                    ->where('earnings_available_at', '<=', now())
                    ->orderBy('earnings_available_at')
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get();

                $count = 0;
                foreach ($candidatePayments as $payment) {
                    $net = (string) $payment->educator_net;
                    if (bccomp($net, $headroom, 2) > 0) {
                        continue;
                    }

                    $wallet = $wallets->get($payment->creator_id);
                    if (! $wallet) {
                        throw new RuntimeException('The settlement wallet is missing for a successful payment.');
                    }
                    if (bccomp((string) $wallet->pending_amount, $net, 2) < 0) {
                        throw new RuntimeException('The pending wallet balance is below the verified payment earnings.');
                    }

                    $pendingBefore = (string) $wallet->pending_amount;
                    $pendingAfter = bcsub($pendingBefore, $net, 2);
                    $availableBefore = (string) $wallet->available_amount;
                    $availableAfter = bcadd($availableBefore, $net, 2);

                    $wallet->update([
                        'pending_amount' => $pendingAfter,
                        'available_amount' => $availableAfter,
                    ]);

                    WalletLedgerEntry::create([
                        'creator_id' => $payment->creator_id,
                        'currency' => $currency,
                        'entry_type' => 'payment_pending_release',
                        'amount' => $net,
                        'balance_before' => $pendingBefore,
                        'balance_after' => $pendingAfter,
                        'source_type' => Payment::class,
                        'source_id' => $payment->id,
                        'reason' => 'Settled course-sale earnings moved from pending',
                    ]);
                    WalletLedgerEntry::create([
                        'creator_id' => $payment->creator_id,
                        'currency' => $currency,
                        'entry_type' => 'payment_release',
                        'amount' => $net,
                        'balance_before' => $availableBefore,
                        'balance_after' => $availableAfter,
                        'source_type' => Payment::class,
                        'source_id' => $payment->id,
                        'reason' => 'Settled course-sale earnings available for withdrawal',
                    ]);

                    $payment->update(['earnings_released_at' => now()]);
                    $headroom = bcsub($headroom, $net, 2);
                    $count++;
                }

                return $count;
            });
        }

        return $released;
    }

    public function markFailed(Payment $payment, array $payload, string $status, ?string $reason = null): void
    {
        DB::transaction(function () use ($payment, $payload, $status, $reason) {
            $payment = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();
            if ($payment->isSuccessful()) {
                return;
            }

            $mapped = match ($status) {
                'cancelled' => Payment::CANCELLED,
                'expired', 'abandoned' => Payment::EXPIRED,
                'failed', 'incomplete', 'declined', 'insufficient_funds', 'authentication_failed',
                'expired_card', 'invalid_details', 'provider_error', 'timed_out' => Payment::FAILED,
                default => Payment::REQUIRES_VERIFICATION,
            };

            $payment->update([
                'status' => $mapped,
                'gateway_payload' => $payload,
                'failure_reason' => $reason,
                'last_reconciliation_at' => now(),
            ]);
        });
    }
}
