<?php

namespace App\Services;

use App\Models\EducatorKycSubmission;
use App\Models\EducatorPayoutProfile;
use App\Models\Creators;
use App\Models\Wallet;
use App\Models\WalletLedgerEntry;
use App\Models\Withdrawal;
use App\Models\WithdrawalOtp;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class WithdrawalService
{
    public function request(int $creatorId, int $payoutProfileId, string $currency, string $amount): Withdrawal
    {
        $currency = strtoupper($currency);
        if (! in_array($currency, ['NGN', 'USD'], true) || ! is_numeric($amount)) {
            throw new RuntimeException('Invalid withdrawal currency or amount.');
        }

        $amount = bcadd($amount, '0', 2);
        if (bccomp($amount, '0.00', 2) <= 0) {
            throw new RuntimeException('Withdrawal amount must be positive.');
        }

        $minimum = '100.00';
        if (bccomp($amount, $minimum, 2) < 0) {
            throw new RuntimeException('Withdrawal amount is below the minimum.');
        }

        return DB::transaction(function () use ($creatorId, $payoutProfileId, $currency, $amount) {
            $kyc = EducatorKycSubmission::where('creator_id', $creatorId)
                ->where('status', 'approved')
                ->latest('reviewed_at')
                ->lockForUpdate()
                ->first();
            if (! $kyc) {
                throw new RuntimeException('Approved educator KYC is required.');
            }

            $creator = Creators::query()->findOrFail($creatorId);
            if ($creator->countryCode() !== strtoupper($kyc->country)) {
                throw new RuntimeException('The verified KYC country must match the creator profile country.');
            }
            if (! $creator->isNigerian() && $currency !== 'USD') {
                throw new RuntimeException('Non-Nigerian educators can withdraw in USD only.');
            }

            $profile = EducatorPayoutProfile::whereKey($payoutProfileId)
                ->where('creator_id', $creatorId)
                ->where('currency', $currency)
                ->where('is_usable', true)
                ->lockForUpdate()
                ->first();
            if (! $profile) {
                throw new RuntimeException('A usable payout destination is required.');
            }

            $wallet = Wallet::where('creator_id', $creatorId)
                ->where('currency', $currency)
                ->lockForUpdate()
                ->first();
            if (! $wallet || bccomp((string) $wallet->available_amount, $amount, 2) < 0) {
                throw new RuntimeException('Insufficient wallet balance.');
            }

            $fee = $currency === 'NGN' ? '50.00' : bcadd(
                bcmul($amount, '0.01', 4),
                '0',
                2
            );
            $fee = $currency === 'USD'
                ? (bccomp($fee, '1.00', 2) < 0 ? '1.00' : (bccomp($fee, '15.00', 2) > 0 ? '15.00' : $fee))
                : $fee;
            $totalDebited = bcadd($amount, $fee, 2);

            if (bccomp((string) $wallet->available_amount, $totalDebited, 2) < 0) {
                throw new RuntimeException('The available balance does not cover the payout fee.');
            }

            $withdrawal = Withdrawal::create([
                'creator_id' => $creatorId,
                'payout_profile_id' => $profile->id,
                'internal_reference' => 'WDR-'.$Str::upper(Str::random(24)),
                'gateway_reference' => 'WDR-'.$Str::upper(Str::random(24)),
                'currency' => $currency,
                'amount' => $amount,
                'fee' => $fee,
                'total_debited' => $totalDebited,
                'status' => Withdrawal::AWAITING_OTP,
                'requested_at' => now(),
            ]);

            $balanceBefore = (string) $wallet->available_amount;
            $balanceAfter = bcsub($balanceBefore, $totalDebited, 2);
            $wallet->update(['available_amount' => $balanceAfter]);

            WalletLedgerEntry::create([
                'creator_id' => $creatorId,
                'currency' => $currency,
                'entry_type' => 'withdrawal_reserve',
                'amount' => $totalDebited,
                'balance_before' => $balanceBefore,
                'balance_after' => $balanceAfter,
                'source_type' => Withdrawal::class,
                'source_id' => $withdrawal->id,
                'reason' => 'Withdrawal requested and awaiting OTP',
            ]);

            $this->sendOtp($withdrawal);
            return $withdrawal->refresh();
        });
    }

    public function sendOtp(Withdrawal $withdrawal): string
    {
        return DB::transaction(function () use ($withdrawal) {
            $otpRecord = WithdrawalOtp::where('withdrawal_id', $withdrawal->id)
                ->lockForUpdate()
                ->latest('id')
                ->first();

            if ($otpRecord && $otpRecord->last_sent_at->gt(now()->subSeconds(60))) {
                throw new RuntimeException('Please wait before requesting another withdrawal OTP.');
            }

            $otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
            WithdrawalOtp::where('withdrawal_id', $withdrawal->id)
                ->whereNull('used_at')
                ->update(['used_at' => now()]);

            WithdrawalOtp::create([
                'withdrawal_id' => $withdrawal->id,
                'otp_hash' => hash('sha256', $otp),
                'expires_at' => now()->addMinutes(10),
                'attempts' => 0,
                'last_sent_at' => now(),
            ]);

            return $otp;
        });
    }

    public function verifyOtp(Withdrawal $withdrawal, string $otp): bool
    {
        return DB::transaction(function () use ($withdrawal, $otp) {
            $record = WithdrawalOtp::where('withdrawal_id', $withdrawal->id)
                ->whereNull('used_at')
                ->where('expires_at', '>', now())
                ->lockForUpdate()
                ->latest('id')
                ->first();

            if (! $record) {
                throw new RuntimeException('The withdrawal OTP is missing or expired.');
            }
            if ($record->attempts >= 5) {
                throw new RuntimeException('Maximum withdrawal OTP attempts exceeded.');
            }

            $record->increment('attempts');
            if (! hash_equals($record->otp_hash, hash('sha256', $otp))) {
                throw new RuntimeException('Incorrect withdrawal OTP.');
            }

            $record->update(['used_at' => now()]);
            $withdrawal->update([
                'status' => Withdrawal::PENDING_REVIEW,
                'failure_reason' => null,
            ]);
            return true;
        });
    }

    public function reject(Withdrawal $withdrawal, int $reviewerId, string $reason): void
    {
        DB::transaction(function () use ($withdrawal, $reviewerId, $reason) {
            $withdrawal = Withdrawal::whereKey($withdrawal->id)->lockForUpdate()->firstOrFail();
            if (in_array($withdrawal->status, [Withdrawal::SUCCESSFUL, Withdrawal::PROCESSING, Withdrawal::REVERSED], true)) {
                throw new RuntimeException('This withdrawal can no longer be rejected.');
            }
            if ($withdrawal->status === Withdrawal::REJECTED) {
                return;
            }

            $this->restoreReservedBalance($withdrawal);
            $withdrawal->update([
                'status' => Withdrawal::REJECTED,
                'failure_reason' => $reason,
                'reviewed_by' => $reviewerId,
                'failed_at' => now(),
            ]);
        });
    }

    public function markFailed(Withdrawal $withdrawal, string $reason): void
    {
        DB::transaction(function () use ($withdrawal, $reason) {
            $withdrawal = Withdrawal::whereKey($withdrawal->id)->lockForUpdate()->firstOrFail();
            if ($withdrawal->status === Withdrawal::FAILED) {
                return;
            }
            if ($withdrawal->status !== Withdrawal::PROCESSING) {
                throw new RuntimeException('Only a processing payout can be marked failed.');
            }
            $this->restoreReservedBalance($withdrawal);
            $withdrawal->update([
                'status' => Withdrawal::FAILED,
                'failure_reason' => $reason,
                'failed_at' => now(),
                'last_reconciliation_at' => now(),
            ]);
        });
    }

    public function approve(Withdrawal $withdrawal, int $reviewerId): void
    {
        DB::transaction(function () use ($withdrawal, $reviewerId) {
            $withdrawal = Withdrawal::whereKey($withdrawal->id)->lockForUpdate()->firstOrFail();
            if ($withdrawal->status !== Withdrawal::PENDING_REVIEW) {
                throw new RuntimeException('The withdrawal is not awaiting review.');
            }
            $withdrawal->update([
                'status' => Withdrawal::APPROVED,
                'approved_at' => now(),
                'reviewed_by' => $reviewerId,
            ]);
        });
    }

    public function process(Withdrawal $withdrawal, BachsService $bachs): void
    {
        DB::transaction(function () use ($withdrawal, $bachs) {
            $withdrawal = Withdrawal::whereKey($withdrawal->id)->lockForUpdate()->firstOrFail();
            if ($withdrawal->status !== Withdrawal::APPROVED) {
                throw new RuntimeException('The withdrawal has not been approved.');
            }

            $profile = EducatorPayoutProfile::whereKey($withdrawal->payout_profile_id)
                ->where('is_usable', true)
                ->firstOrFail();

            $payout = $bachs->createPayout([
                'destination' => $profile->gateway_destination_id,
                'amount' => (string) $withdrawal->amount,
                'reference' => $withdrawal->gateway_reference,
                'narration' => 'Crescias withdrawal',
            ], 'withdrawal-'.$withdrawal->internal_reference);

            $withdrawal->update([
                'gateway_payout_id' => $payout['payout_id'] ?? $payout['id'] ?? null,
                'status' => Withdrawal::PROCESSING,
                'processing_at' => now(),
            ]);

            if (! $withdrawal->gateway_payout_id) {
                throw new RuntimeException('Bachs did not return a payout ID.');
            }
        });
    }

    private function restoreReservedBalance(Withdrawal $withdrawal): void
    {
        $wallet = Wallet::where('creator_id', $withdrawal->creator_id)
            ->where('currency', $withdrawal->currency)
            ->lockForUpdate()
            ->firstOrFail();

        $balanceBefore = (string) $wallet->available_amount;
        $balanceAfter = bcadd($balanceBefore, (string) $withdrawal->total_debited, 2);

        $wallet->update(['available_amount' => $balanceAfter]);

        WalletLedgerEntry::create([
            'creator_id' => $withdrawal->creator_id,
            'currency' => $withdrawal->currency,
            'entry_type' => 'withdrawal_restore',
            'amount' => (string) $withdrawal->total_debited,
            'balance_before' => $balanceBefore,
            'balance_after' => $balanceAfter,
            'source_type' => Withdrawal::class,
            'source_id' => $withdrawal->id,
            'reason' => 'Withdrawal rejected or failed',
        ]);
    }
}
