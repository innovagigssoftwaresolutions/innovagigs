<?php

namespace App\Services;

use App\Models\Enrollment;
use App\Models\Payment;
use App\Models\Wallet;
use App\Models\WalletLedgerEntry;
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
            $amount = (string) ($data['amount'] ?? $payload['amount'] ?? $payment->gross_amount);
            $currency = strtoupper((string) ($data['currency'] ?? $payload['currency'] ?? $payment->currency));
            $chargeId = (string) ($data['charge_id'] ?? $data['id'] ?? $payload['charge_id'] ?? '');

            if (! is_numeric($amount) || bccomp($amount, $payment->gross_amount, 2) !== 0) {
                throw new RuntimeException('Verified payment amount did not match the stored course price.');
            }
            if ($currency !== $payment->currency) {
                throw new RuntimeException('Verified payment currency did not match the stored payment currency.');
            }

            $feeValue = $data['processing_fee']
                ?? $data['fees']['amount']
                ?? $payload['processing_fee']
                ?? $payload['fees']['amount']
                ?? '0.00';
            if (! is_numeric($feeValue) || bccomp((string) $feeValue, '0', 2) < 0) {
                throw new RuntimeException('Verified payment contained an invalid processing fee.');
            }
            $fee = bcadd((string) $feeValue, '0', 2);
            $feeCurrency = strtoupper((string) (
                $data['processing_fee_currency']
                ?? $data['fees']['currency']
                ?? $payload['processing_fee_currency']
                ?? $payload['fees']['currency']
                ?? $currency
            ));

            $commissionPercentage = (string) $payment->commission_percentage;
            $commissionAmount = $this->percentageAmount($amount, $commissionPercentage);
            $educatorNet = bcsub($amount, $commissionAmount, 2);

            $wallet = Wallet::where('creator_id', $payment->creator_id)
                ->where('currency', $payment->currency)
                ->lockForUpdate()
                ->firstOrCreate(
                    ['creator_id' => $payment->creator_id, 'currency' => $payment->currency],
                    ['available_amount' => '0.00', 'pending_amount' => '0.00']
                );

            $balanceBefore = (string) $wallet->available_amount;
            $balanceAfter = bcadd($balanceBefore, $educatorNet, 2);

            $wallet->update(['available_amount' => $balanceAfter]);

            WalletLedgerEntry::create([
                'creator_id' => $payment->creator_id,
                'currency' => $payment->currency,
                'entry_type' => 'payment_credit',
                'amount' => $educatorNet,
                'balance_before' => $balanceBefore,
                'balance_after' => $balanceAfter,
                'source_type' => Payment::class,
                'source_id' => $payment->id,
                'reason' => 'Successful course sale',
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
                'commission_amount' => $commissionAmount,
                'educator_net' => $educatorNet,
                'actual_collected_amount' => $amount,
                'verified_at' => now(),
                'succeeded_at' => now(),
                'last_reconciliation_at' => now(),
                'failure_reason' => null,
            ]);
        });
    }

    private function percentageAmount(string $amount, string $percentage): string
    {
        $value = bcmul($amount, bcdiv($percentage, '100', 8), 8);

        return bcadd($value, '0.005', 2);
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
                'failed', 'declined', 'insufficient_funds', 'authentication_failed',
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
