<?php

namespace App\Services;

use App\Mail\WithdrawalOtpMail;
use App\Models\Creators;
use App\Models\EducatorKycSubmission;
use App\Models\EducatorPayoutProfile;
use App\Models\User;
use App\Models\Wallet;
use App\Models\WalletLedgerEntry;
use App\Models\Withdrawal;
use App\Models\WithdrawalOtp;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use RuntimeException;

class WithdrawalService
{
    public const MINIMUM_AMOUNT = '100.00';
    public const NGN_FEE = '50.00';
    public const USD_FEE_RATE = '0.01';
    public const USD_MIN_FEE = '1.00';
    public const USD_MAX_FEE = '15.00';
    public const OTP_TTL_MINUTES = 10;
    public const OTP_RESEND_COOLDOWN_SECONDS = 60;
    public const OTP_MAX_ATTEMPTS = 5;
    public const OTP_CREATOR_RATE_LIMIT = 5;
    public const OTP_CREATOR_RATE_DECAY_SECONDS = 600;

    /**
     * Calculate the withdrawal fee using exact decimal math.
     * NGN: flat 50.00. USD: 1% round-half-up, min 1.00, max 15.00.
     */
    public static function calculateFee(string $currency, string $amount): string
    {
        $currency = strtoupper($currency);
        $amount = bcadd($amount, '0', 2);

        if ($currency === 'NGN') {
            return self::NGN_FEE;
        }

        // Round-half-up to 2 decimal places: e.g. 150.50 * 0.01 = 1.5050 -> 1.51
        $raw = bcmul($amount, self::USD_FEE_RATE, 4);
        $fee = bcadd($raw, '0.005', 2);

        if (bccomp($fee, self::USD_MIN_FEE, 2) < 0) {
            return self::USD_MIN_FEE;
        }
        if (bccomp($fee, self::USD_MAX_FEE, 2) > 0) {
            return self::USD_MAX_FEE;
        }

        return $fee;
    }

    /**
     * Maximum net amount an educator can withdraw from an available balance
     * after accounting for the exact payout fee (and configured max limit).
     */
    public static function maxWithdrawableAmount(string $currency, string $availableBalance): string
    {
        $currency = strtoupper($currency);
        $available = bcadd($availableBalance, '0', 2);

        if (bccomp($available, '0.00', 2) <= 0) {
            return '0.00';
        }

        if ($currency === 'NGN') {
            $max = bcsub($available, self::NGN_FEE, 2);
            $result = bccomp($max, '0.00', 2) > 0 ? $max : '0.00';
        } else {
            // USD: 1% fee (min $1.00, max $15.00)
            if (bccomp($available, self::USD_MIN_FEE, 2) <= 0) {
                $result = '0.00';
            } elseif (bccomp(bcsub($available, self::USD_MAX_FEE, 2), '1500.00', 2) >= 0) {
                $result = bcsub($available, self::USD_MAX_FEE, 2);
            } elseif (bccomp($available, '101.00', 2) <= 0) {
                $result = bcsub($available, self::USD_MIN_FEE, 2);
            } else {
                $candidate = bcdiv($available, '1.01', 2);
                while (bccomp($candidate, '0.00', 2) > 0
                    && bccomp(bcadd($candidate, self::calculateFee('USD', $candidate), 2), $available, 2) > 0) {
                    $candidate = bcsub($candidate, '0.01', 2);
                }
                $result = $candidate;
            }
        }

        $configuredMax = \App\Support\FinancialSettings::maxWithdrawal($currency);
        if ($configuredMax !== null && bccomp($result, $configuredMax, 2) > 0) {
            return $configuredMax;
        }

        return $result;
    }

    /**
     * Step 1: validate eligibility and create an AWAITING_OTP request.
     * Funds are NOT reserved here — reservation happens atomically only
     * after successful OTP verification (so abandoned requests never lock funds).
     */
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

        $minAmount = \App\Support\FinancialSettings::minWithdrawal($currency);
        if (bccomp($amount, $minAmount, 2) < 0) {
            throw new RuntimeException("Withdrawal amount is below the minimum ({$currency} {$minAmount}).");
        }

        $maxAmount = \App\Support\FinancialSettings::maxWithdrawal($currency);
        if ($maxAmount !== null && bccomp($amount, $maxAmount, 2) > 0) {
            throw new RuntimeException("Withdrawal amount exceeds the maximum ({$currency} {$maxAmount}).");
        }

        $fee = self::calculateFee($currency, $amount);
        $totalDebited = bcadd($amount, $fee, 2);

        $withdrawal = DB::transaction(function () use ($creatorId, $payoutProfileId, $currency, $amount, $fee, $totalDebited) {
            $this->assertEligibility($creatorId, $payoutProfileId, $currency, lock: true);

            $wallet = Wallet::where('creator_id', $creatorId)
                ->where('currency', $currency)
                ->lockForUpdate()
                ->first();

            if (! $wallet || bccomp((string) $wallet->available_amount, $amount, 2) < 0) {
                throw new RuntimeException('Insufficient wallet balance.');
            }

            if (bccomp((string) $wallet->available_amount, $totalDebited, 2) < 0) {
                throw new RuntimeException('The available balance does not cover the payout fee.');
            }

            return Withdrawal::create([
                'creator_id' => $creatorId,
                'payout_profile_id' => $payoutProfileId,
                'internal_reference' => 'WDR-'.Str::upper(Str::random(24)),
                'gateway_reference' => 'WDR-'.Str::upper(Str::random(24)),
                'currency' => $currency,
                'amount' => $amount,
                'fee' => $fee,
                'total_debited' => $totalDebited,
                'status' => Withdrawal::AWAITING_OTP,
                'requested_at' => now(),
            ]);
        });

        // Sent after commit so rolled-back requests never email dead codes.
        $this->sendOtp($withdrawal);

        return $withdrawal->refresh();
    }

    /**
     * Generate, store (HMAC-hashed) and synchronously email a withdrawal OTP.
     */
    public function sendOtp(Withdrawal $withdrawal): string
    {
        $rateKey = 'withdrawal-otp:creator:'.$withdrawal->creator_id;
        if (RateLimiter::tooManyAttempts($rateKey, self::OTP_CREATOR_RATE_LIMIT)) {
            throw new RuntimeException('Too many OTP requests. Please wait before trying again.');
        }

        [$otp, $freshWithdrawal] = DB::transaction(function () use ($withdrawal) {
            $locked = Withdrawal::whereKey($withdrawal->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== Withdrawal::AWAITING_OTP) {
                throw new RuntimeException('This withdrawal is no longer awaiting OTP verification.');
            }

            $otpRecord = WithdrawalOtp::where('withdrawal_id', $locked->id)
                ->lockForUpdate()
                ->latest('id')
                ->first();

            if ($otpRecord && $otpRecord->last_sent_at->gt(now()->subSeconds(self::OTP_RESEND_COOLDOWN_SECONDS))) {
                throw new RuntimeException('Please wait before requesting another withdrawal OTP.');
            }

            $otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

            WithdrawalOtp::where('withdrawal_id', $locked->id)
                ->whereNull('used_at')
                ->update(['used_at' => now()]);

            WithdrawalOtp::create([
                'withdrawal_id' => $locked->id,
                'otp_hash' => $this->hashOtp($otp),
                'expires_at' => now()->addMinutes(self::OTP_TTL_MINUTES),
                'attempts' => 0,
                'last_sent_at' => now(),
            ]);

            return [$otp, $locked];
        });

        RateLimiter::hit($rateKey, self::OTP_CREATOR_RATE_DECAY_SECONDS);

        $creator = Creators::with('user:id,name,email')->findOrFail($freshWithdrawal->creator_id);
        $recipientEmail = $creator->user?->email ?: $creator->email;
        $recipientName = $creator->name;

        Mail::to($recipientEmail)->send(new WithdrawalOtpMail(
            $freshWithdrawal,
            $otp,
            $recipientName,
            self::OTP_TTL_MINUTES,
        ));

        return $otp;
    }

    /**
     * Step 2: verify the OTP and atomically reserve wallet funds.
     *
     * IMPORTANT: Never throws inside the DB transaction when updating OTP
     * attempt counters or cancelling an un-fundable withdrawal, so the failed
     * attempt counter and lockout ALWAYS persist.
     */
    public function verifyOtp(Withdrawal $withdrawal, string $otp, ?int $actingCreatorId = null): bool
    {
        $result = DB::transaction(function () use ($withdrawal, $otp, $actingCreatorId) {
            $locked = Withdrawal::whereKey($withdrawal->id)->lockForUpdate()->firstOrFail();

            if ($actingCreatorId !== null && (int) $locked->creator_id !== $actingCreatorId) {
                return ['ok' => false, 'error' => 'You are not authorized to verify this withdrawal.'];
            }

            if ($locked->status !== Withdrawal::AWAITING_OTP) {
                return ['ok' => false, 'error' => 'This withdrawal is no longer awaiting OTP verification.'];
            }

            $record = WithdrawalOtp::where('withdrawal_id', $locked->id)
                ->whereNull('used_at')
                ->whereNull('locked_at')
                ->where('expires_at', '>', now())
                ->lockForUpdate()
                ->latest('id')
                ->first();

            if (! $record) {
                return ['ok' => false, 'error' => 'The withdrawal OTP is missing or expired.'];
            }

            if ($record->attempts >= self::OTP_MAX_ATTEMPTS) {
                $record->update(['locked_at' => now()]);
                return ['ok' => false, 'error' => 'Maximum withdrawal OTP attempts exceeded.'];
            }

            $newAttempts = $record->attempts + 1;

            if (! hash_equals($record->otp_hash, $this->hashOtp($otp))) {
                $updates = ['attempts' => $newAttempts];
                if ($newAttempts >= self::OTP_MAX_ATTEMPTS) {
                    $updates['locked_at'] = now();
                    $record->update($updates);
                    return ['ok' => false, 'error' => 'Maximum withdrawal OTP attempts exceeded.'];
                }

                $record->update($updates);
                return ['ok' => false, 'error' => 'Incorrect withdrawal OTP.'];
            }

            $record->update(['attempts' => $newAttempts, 'used_at' => now()]);

            // Re-validate eligibility at reservation time.
            try {
                $this->assertEligibility($locked->creator_id, $locked->payout_profile_id, $locked->currency, lock: true);
            } catch (RuntimeException $e) {
                $this->invalidateUnusedOtps($locked->id);
                $locked->update([
                    'status' => Withdrawal::CANCELLED,
                    'failure_reason' => $e->getMessage(),
                    'cancelled_at' => now(),
                ]);
                return ['ok' => false, 'error' => $e->getMessage()];
            }

            $fee = self::calculateFee($locked->currency, (string) $locked->amount);
            $totalDebited = bcadd((string) $locked->amount, $fee, 2);

            $wallet = Wallet::where('creator_id', $locked->creator_id)
                ->where('currency', $locked->currency)
                ->lockForUpdate()
                ->first();

            if (! $wallet || bccomp((string) $wallet->available_amount, $totalDebited, 2) < 0) {
                $this->invalidateUnusedOtps($locked->id);
                $locked->update([
                    'status' => Withdrawal::CANCELLED,
                    'failure_reason' => 'Insufficient wallet balance at OTP verification.',
                    'cancelled_at' => now(),
                ]);
                return ['ok' => false, 'error' => 'Insufficient wallet balance.'];
            }

            // Guard against double-reserving if a legacy row already holds a reserve entry.
            $alreadyReserved = WalletLedgerEntry::where('source_type', Withdrawal::class)
                ->where('source_id', $locked->id)
                ->where('entry_type', 'withdrawal_reserve')
                ->where('currency', $locked->currency)
                ->exists();

            if (! $alreadyReserved) {
                $balanceBefore = (string) $wallet->available_amount;
                $balanceAfter = bcsub($balanceBefore, $totalDebited, 2);
                $wallet->update(['available_amount' => $balanceAfter]);

                WalletLedgerEntry::create([
                    'creator_id' => $locked->creator_id,
                    'currency' => $locked->currency,
                    'entry_type' => 'withdrawal_reserve',
                    'amount' => $totalDebited,
                    'balance_before' => $balanceBefore,
                    'balance_after' => $balanceAfter,
                    'source_type' => Withdrawal::class,
                    'source_id' => $locked->id,
                    'reason' => 'Withdrawal OTP verified and funds reserved for admin review',
                ]);
            }

            $locked->update([
                'fee' => $fee,
                'total_debited' => $totalDebited,
                'status' => Withdrawal::PENDING_REVIEW,
                'otp_verified_at' => now(),
                'failure_reason' => null,
            ]);

            return ['ok' => true, 'error' => null];
        });

        if (! $result['ok']) {
            throw new RuntimeException($result['error']);
        }

        return true;
    }

    /**
     * Cancel an unverified (AWAITING_OTP) withdrawal request.
     * Safely restores any legacy reservation if present.
     */
    public function cancel(Withdrawal $withdrawal, int $creatorId, string $reason = 'Cancelled by educator'): void
    {
        DB::transaction(function () use ($withdrawal, $creatorId, $reason) {
            $locked = Withdrawal::whereKey($withdrawal->id)->lockForUpdate()->firstOrFail();

            if ((int) $locked->creator_id !== $creatorId) {
                throw new RuntimeException('You are not authorized to cancel this withdrawal.');
            }

            if ($locked->status === Withdrawal::CANCELLED) {
                return;
            }

            if (! $locked->canTransitionTo(Withdrawal::CANCELLED)) {
                throw new RuntimeException('This withdrawal can no longer be cancelled.');
            }

            $this->invalidateUnusedOtps($locked->id);
            $this->restoreReservedBalanceIfHeld($locked, 'Withdrawal cancelled by educator');

            $locked->update([
                'status' => Withdrawal::CANCELLED,
                'failure_reason' => $reason,
                'cancelled_at' => now(),
            ]);
        });
    }

    /**
     * Expire abandoned AWAITING_OTP withdrawal requests and safely release
     * any legacy wallet reservations attached to them.
     */
    public function expireStale(int $olderThanMinutes = 30): int
    {
        $ids = Withdrawal::query()
            ->where('status', Withdrawal::AWAITING_OTP)
            ->where('requested_at', '<=', now()->subMinutes($olderThanMinutes))
            ->pluck('id');

        $expired = 0;
        foreach ($ids as $id) {
            $didExpire = DB::transaction(function () use ($id) {
                $locked = Withdrawal::whereKey($id)->lockForUpdate()->first();
                if (! $locked || $locked->status !== Withdrawal::AWAITING_OTP) {
                    return false;
                }

                $this->invalidateUnusedOtps($locked->id);
                $this->restoreReservedBalanceIfHeld($locked, 'Abandoned withdrawal OTP expired');

                $locked->update([
                    'status' => Withdrawal::EXPIRED,
                    'failure_reason' => 'OTP verification expired.',
                    'failed_at' => now(),
                ]);

                return true;
            });

            if ($didExpire) {
                $expired++;
            }
        }

        return $expired;
    }

    public function reject(Withdrawal $withdrawal, int $reviewerId, string $reason): void
    {
        $reviewer = $this->assertPrimaryAdmin($reviewerId);

        DB::transaction(function () use ($withdrawal, $reviewer, $reason) {
            $locked = Withdrawal::whereKey($withdrawal->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === Withdrawal::REJECTED) {
                return;
            }

            if (! $locked->canTransitionTo(Withdrawal::REJECTED)) {
                throw new RuntimeException('This withdrawal can no longer be rejected.');
            }

            $before = ['status' => $locked->status];
            $this->invalidateUnusedOtps($locked->id);
            $restored = $this->restoreReservedBalanceIfHeld($locked, 'Withdrawal rejected by admin');

            $locked->update([
                'status' => Withdrawal::REJECTED,
                'failure_reason' => $reason,
                'reviewed_by' => $reviewer->id,
                'failed_at' => now(),
            ]);

            $this->writeAuditLog(
                $reviewer->id,
                'withdrawal.rejected',
                $locked,
                $before,
                ['status' => Withdrawal::REJECTED, 'balance_restored' => $restored],
                $reason,
            );
        });
    }

    public function markFailed(Withdrawal $withdrawal, string $reason, ?string $gatewayStatus = 'failed'): void
    {
        DB::transaction(function () use ($withdrawal, $reason, $gatewayStatus) {
            $locked = Withdrawal::whereKey($withdrawal->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === Withdrawal::FAILED) {
                return;
            }

            if (! $locked->canTransitionTo(Withdrawal::FAILED)) {
                throw new RuntimeException('Only a submitting or processing payout can be marked failed.');
            }

            $before = ['status' => $locked->status];
            $restored = $this->restoreReservedBalanceIfHeld($locked, 'Withdrawal payout failed');

            $locked->update([
                'status' => Withdrawal::FAILED,
                'gateway_status' => $gatewayStatus,
                'failure_reason' => $reason,
                'failed_at' => now(),
                'last_reconciliation_at' => now(),
            ]);

            $this->writeAuditLog(
                null,
                'withdrawal.failed',
                $locked,
                $before,
                ['status' => Withdrawal::FAILED, 'gateway_status' => $gatewayStatus, 'balance_restored' => $restored],
                $reason,
            );
        });
    }

    public function markSuccessful(Withdrawal $withdrawal, ?string $gatewayStatus = 'paid'): void
    {
        DB::transaction(function () use ($withdrawal, $gatewayStatus) {
            $locked = Withdrawal::whereKey($withdrawal->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === Withdrawal::SUCCESSFUL) {
                return;
            }

            if (! $locked->canTransitionTo(Withdrawal::SUCCESSFUL)) {
                throw new RuntimeException('Only a submitting or processing payout can be marked successful.');
            }

            $before = ['status' => $locked->status];
            $locked->update([
                'status' => Withdrawal::SUCCESSFUL,
                'gateway_status' => $gatewayStatus,
                'successful_at' => now(),
                'last_reconciliation_at' => now(),
                'failure_reason' => null,
            ]);

            $this->writeAuditLog(
                null,
                'withdrawal.successful',
                $locked,
                $before,
                ['status' => Withdrawal::SUCCESSFUL, 'gateway_status' => $gatewayStatus],
                'Payout confirmed by Bachs',
            );
        });
    }

    /**
     * Handle a payout returned or reversed by Bachs after processing or payment.
     * Credits the creator wallet once using a distinct `withdrawal_reversal` entry.
     */
    public function markReversed(Withdrawal $withdrawal, string $reason, ?string $gatewayStatus = 'reversed'): void
    {
        DB::transaction(function () use ($withdrawal, $reason, $gatewayStatus) {
            $locked = Withdrawal::whereKey($withdrawal->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === Withdrawal::REVERSED) {
                return;
            }

            if (! $locked->canTransitionTo(Withdrawal::REVERSED)) {
                throw new RuntimeException('Only a processing or successful payout can be marked reversed.');
            }

            $before = ['status' => $locked->status];
            $restored = $this->restoreReservedBalanceIfHeld($locked, $reason, 'withdrawal_reversal');

            $locked->update([
                'status' => Withdrawal::REVERSED,
                'gateway_status' => $gatewayStatus,
                'failure_reason' => $reason,
                'failed_at' => now(),
                'last_reconciliation_at' => now(),
            ]);

            $this->writeAuditLog(
                null,
                'withdrawal.reversed',
                $locked,
                $before,
                ['status' => Withdrawal::REVERSED, 'gateway_status' => $gatewayStatus, 'balance_restored' => $restored],
                $reason,
            );
        });
    }

    public function approve(Withdrawal $withdrawal, int $reviewerId): void
    {
        $reviewer = $this->assertPrimaryAdmin($reviewerId);

        DB::transaction(function () use ($withdrawal, $reviewer) {
            $locked = Withdrawal::whereKey($withdrawal->id)->lockForUpdate()->firstOrFail();

            if (! $locked->canTransitionTo(Withdrawal::APPROVED)) {
                throw new RuntimeException('The withdrawal is not awaiting review.');
            }

            $before = ['status' => $locked->status];
            $locked->update([
                'status' => Withdrawal::APPROVED,
                'approved_at' => now(),
                'reviewed_by' => $reviewer->id,
            ]);

            $this->writeAuditLog(
                $reviewer->id,
                'withdrawal.approved',
                $locked,
                $before,
                ['status' => Withdrawal::APPROVED],
                'Approved by primary admin',
            );
        });
    }

    /**
     * Two-phase payout submission to prevent double-pay on gateway timeouts:
     * 1. Lock -> APPROVED -> SUBMITTING (committed before any HTTP call).
     * 2. Call Bachs outside the DB transaction using a stable idempotency key.
     * 3. Lock -> record gateway_payout_id -> PROCESSING.
     *
     * If phase 2 times out or fails, the withdrawal remains SUBMITTING and
     * cannot be rejected/refunded until reconciled with Bachs.
     */
    public function process(Withdrawal $withdrawal, BachsService $bachs, int $reviewerId): void
    {
        $reviewer = $this->assertPrimaryAdmin($reviewerId);

        // Phase 1: claim and persist SUBMITTING before touching the network.
        [$claimed, $profile] = DB::transaction(function () use ($withdrawal, $reviewer) {
            $locked = Withdrawal::whereKey($withdrawal->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== Withdrawal::APPROVED || ! $locked->canTransitionTo(Withdrawal::SUBMITTING)) {
                throw new RuntimeException('The withdrawal has not been approved.');
            }

            $profile = EducatorPayoutProfile::whereKey($locked->payout_profile_id)
                ->where('creator_id', $locked->creator_id)
                ->where('currency', $locked->currency)
                ->where('is_usable', true)
                ->first();

            if (! $profile) {
                throw new RuntimeException('A usable payout destination matching this currency is required.');
            }

            $before = ['status' => $locked->status];
            $locked->update([
                'status' => Withdrawal::SUBMITTING,
                'gateway_submitted_at' => now(),
                'reviewed_by' => $reviewer->id,
            ]);

            $this->writeAuditLog(
                $reviewer->id,
                'withdrawal.submitting',
                $locked,
                $before,
                ['status' => Withdrawal::SUBMITTING],
                'Submitting payout to Bachs',
            );

            return [$locked, $profile];
        });

        // Phase 2: external calls outside any database transaction/lock.
        // If the destination belongs to an educator's connected Bachs account,
        // first transfer the payout amount from Crescias' platform balance to
        // that connected account, then trigger the payout on the connected account
        // via X-Account-Id (with platform paying the payout fee per fees.collector=platform).
        $connectedAccountId = $profile->bachs_account_id ?: null;
        if ($connectedAccountId !== null && ! $claimed->gateway_transfer_id) {
            $transfer = $bachs->createTransfer([
                'destination' => $connectedAccountId,
                'amount' => (string) $claimed->amount,
                'currency' => $claimed->currency,
                'description' => 'Crescias educator withdrawal '.$claimed->internal_reference,
                'transfer_group' => $claimed->internal_reference,
            ], 'transfer-'.$claimed->internal_reference);

            $transferId = (string) ($transfer['id'] ?? $transfer['transfer_id'] ?? '');
            if ($transferId !== '') {
                $claimed->update(['gateway_transfer_id' => $transferId]);
            }
        }

        $payout = $bachs->createPayout([
            'destination' => $profile->gateway_destination_id,
            'amount' => (string) $claimed->amount,
            'reference' => $claimed->gateway_reference,
            'narration' => 'Crescias withdrawal',
        ], 'withdrawal-'.$claimed->internal_reference, $connectedAccountId);

        $payoutId = $payout['payout_id'] ?? $payout['id'] ?? null;
        if (! is_string($payoutId) || $payoutId === '') {
            throw new RuntimeException('Bachs did not return a payout ID.');
        }

        // Phase 3: record provider payout ID and mark PROCESSING.
        DB::transaction(function () use ($claimed, $payoutId, $payout, $reviewer) {
            $locked = Withdrawal::whereKey($claimed->id)->lockForUpdate()->firstOrFail();

            if (! in_array($locked->status, [Withdrawal::SUBMITTING, Withdrawal::PROCESSING], true)) {
                return;
            }

            $before = ['status' => $locked->status];
            $gatewayStatus = isset($payout['status']) && is_string($payout['status'])
                ? strtolower($payout['status'])
                : 'processing';

            $locked->update([
                'gateway_payout_id' => $payoutId,
                'gateway_status' => $gatewayStatus,
                'status' => Withdrawal::PROCESSING,
                'processing_at' => $locked->processing_at ?? now(),
            ]);

            $this->writeAuditLog(
                $reviewer->id,
                'withdrawal.processing',
                $locked,
                $before,
                ['status' => Withdrawal::PROCESSING, 'gateway_payout_id' => $payoutId],
                'Payout accepted by Bachs',
            );
        });
    }

    /**
     * Pull back funds from a connected account to Crescias' platform balance
     * when a payout fails or reverses after the platform-to-account transfer succeeded.
     */
    public function clawbackTransfer(Withdrawal $withdrawal, BachsService $bachs, ?int $reviewerId = null): string
    {
        if ($reviewerId !== null) {
            $this->assertPrimaryAdmin($reviewerId);
        }

        $withdrawal->loadMissing('payoutProfile');
        if (! in_array($withdrawal->status, [Withdrawal::FAILED, Withdrawal::REVERSED], true)) {
            throw new RuntimeException('Only a failed or reversed withdrawal transfer can be clawed back.');
        }

        if ($withdrawal->gateway_clawback_transfer_id) {
            return $withdrawal->gateway_clawback_transfer_id;
        }

        $connectedAccountId = $withdrawal->payoutProfile?->bachs_account_id;
        if (! $withdrawal->gateway_transfer_id || ! $connectedAccountId) {
            throw new RuntimeException('No connected-account transfer is recorded for this withdrawal.');
        }

        $transfer = $bachs->createTransfer([
            'destination' => 'self',
            'amount' => (string) $withdrawal->amount,
            'currency' => $withdrawal->currency,
            'description' => 'Clawback for failed withdrawal '.$withdrawal->internal_reference,
            'transfer_group' => $withdrawal->internal_reference,
        ], 'clawback-'.$withdrawal->internal_reference, $connectedAccountId);

        $clawbackId = (string) ($transfer['id'] ?? $transfer['transfer_id'] ?? '');
        if ($clawbackId === '') {
            throw new RuntimeException('Bachs did not return a clawback transfer ID.');
        }

        DB::transaction(function () use ($withdrawal, $clawbackId, $reviewerId) {
            $locked = Withdrawal::whereKey($withdrawal->id)->lockForUpdate()->firstOrFail();
            if ($locked->gateway_clawback_transfer_id) {
                return;
            }
            $locked->update(['gateway_clawback_transfer_id' => $clawbackId]);
            $this->writeAuditLog(
                $reviewerId,
                'withdrawal.transfer_clawed_back',
                $locked,
                ['gateway_transfer_id' => $locked->gateway_transfer_id],
                ['gateway_clawback_transfer_id' => $clawbackId],
                'Pulled failed payout funds back from connected account to platform balance',
            );
        });

        return $clawbackId;
    }

    /**
     * Validate the creator's latest KYC, Bachs connected account, country match,
     * currency/country rules, and usable payout destination.
     */
    private function assertEligibility(int $creatorId, int $payoutProfileId, string $currency, bool $lock = false): void
    {
        $creatorQuery = Creators::with('bachsAccount')->whereKey($creatorId);
        if ($lock) {
            $creatorQuery->lockForUpdate();
        }
        $creator = $creatorQuery->firstOrFail();

        if ($creator->hasCountryMismatch()) {
            throw new RuntimeException('Your Crescias country does not match your verified Bachs account country. Withdrawals are paused until reconciled.');
        }

        $country = $creator->countryCode();
        if (! \App\Support\Countries::isBachsSupported($country)) {
            throw new RuntimeException('Withdrawals are not currently supported for your selected country.');
        }

        $bachsAccount = $creator->bachsAccount;
        if ($bachsAccount) {
            if (! $bachsAccount->isApproved()) {
                throw new RuntimeException('Approved educator KYC is required.');
            }
            if ($bachsAccount->country && strtoupper($bachsAccount->country) !== $country) {
                throw new RuntimeException('The verified Bachs account country must match your educator country.');
            }
            if (! $bachsAccount->hasActivePayoutCapability()) {
                throw new RuntimeException('Payouts are not currently enabled on your Bachs connected account.');
            }
        } else {
            $kycQuery = EducatorKycSubmission::where('creator_id', $creatorId)
                ->orderByDesc('submitted_at')
                ->orderByDesc('id');
            if ($lock) {
                $kycQuery->lockForUpdate();
            }
            $kyc = $kycQuery->first();

            if (! $kyc || $kyc->status !== 'approved') {
                throw new RuntimeException('Approved educator KYC is required.');
            }

            if ($country !== strtoupper((string) $kyc->country)) {
                throw new RuntimeException('The verified KYC country must match the creator profile country.');
            }
        }

        if (! $creator->isNigerian() && $currency !== 'USD') {
            throw new RuntimeException('Non-Nigerian educators can withdraw in USD only.');
        }

        $profileQuery = EducatorPayoutProfile::whereKey($payoutProfileId)
            ->where('creator_id', $creatorId)
            ->where('currency', $currency)
            ->where('is_usable', true);
        if ($lock) {
            $profileQuery->lockForUpdate();
        }

        $profile = $profileQuery->first();
        if (! $profile) {
            throw new RuntimeException('A usable payout destination matching this currency is required.');
        }

        if ($bachsAccount && $profile->bachs_account_id && $profile->bachs_account_id !== $bachsAccount->account_id) {
            throw new RuntimeException('The payout destination does not belong to your connected Bachs account.');
        }

        if ($currency === 'NGN' && $profile->country && strtoupper($profile->country) !== 'NG') {
            throw new RuntimeException('NGN withdrawals require a Nigerian payout destination.');
        }

        if ($profile->available_for_withdrawal_at && $profile->available_for_withdrawal_at->isFuture()) {
            throw new RuntimeException(
                'For security, newly added payout destinations have a holding period until '
                .$profile->available_for_withdrawal_at->format('M j, Y H:i').' UTC.'
            );
        }
    }

    private function assertPrimaryAdmin(int $reviewerId): User
    {
        $reviewer = User::query()->findOrFail($reviewerId);

        if (! $reviewer->isAdmin() || ! $reviewer->isPrimaryAdmin() || $reviewer->isSuspended()) {
            throw new RuntimeException('Only the primary administrator can perform this withdrawal action.');
        }

        return $reviewer;
    }

    private function hashOtp(string $otp): string
    {
        return hash_hmac('sha256', $otp, (string) config('app.key'));
    }

    private function invalidateUnusedOtps(int $withdrawalId): void
    {
        WithdrawalOtp::where('withdrawal_id', $withdrawalId)
            ->whereNull('used_at')
            ->update(['used_at' => now()]);
    }

    /**
     * Safely restore reserved funds ONLY if a reserve ledger entry exists
     * and no restore or reversal ledger entry has been written yet.
     */
    private function restoreReservedBalanceIfHeld(
        Withdrawal $withdrawal,
        string $reason,
        string $entryType = 'withdrawal_restore',
    ): bool {
        $hasReserve = WalletLedgerEntry::where('source_type', Withdrawal::class)
            ->where('source_id', $withdrawal->id)
            ->where('entry_type', 'withdrawal_reserve')
            ->where('currency', $withdrawal->currency)
            ->exists();

        if (! $hasReserve) {
            return false;
        }

        $alreadyRestored = WalletLedgerEntry::where('source_type', Withdrawal::class)
            ->where('source_id', $withdrawal->id)
            ->whereIn('entry_type', ['withdrawal_restore', 'withdrawal_reversal'])
            ->where('currency', $withdrawal->currency)
            ->exists();

        if ($alreadyRestored) {
            return false;
        }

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
            'entry_type' => $entryType,
            'amount' => (string) $withdrawal->total_debited,
            'balance_before' => $balanceBefore,
            'balance_after' => $balanceAfter,
            'source_type' => Withdrawal::class,
            'source_id' => $withdrawal->id,
            'reason' => $reason,
        ]);

        return true;
    }

    private function writeAuditLog(
        ?int $actorId,
        string $action,
        Withdrawal $withdrawal,
        array $before,
        array $after,
        ?string $reason = null,
    ): void {
        DB::table('financial_audit_logs')->insert([
            'actor_id' => $actorId,
            'action' => $action,
            'subject_type' => Withdrawal::class,
            'subject_id' => $withdrawal->id,
            'before' => json_encode($before),
            'after' => json_encode($after),
            'reason' => $reason,
            'ip_address' => app()->runningInConsole() ? null : request()?->ip(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
