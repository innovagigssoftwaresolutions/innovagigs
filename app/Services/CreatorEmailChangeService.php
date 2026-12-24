<?php

namespace App\Services;

use App\Mail\CreatorEmailChangedAlertMail;
use App\Mail\CreatorEmailChangeOtpMail;
use App\Models\CreatorEmailChangeRequest;
use App\Models\Creators;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Secure creator email-change workflow:
 * - Before KYC approval: current password + OTP on the NEW email.
 * - After KYC approval:  current password + OTP on the OLD email + OTP on the NEW email.
 * - Never reveals whether an email belongs to another account.
 * - Always notifies the old email address after completion and syncs Bachs contact_email when connected.
 */
class CreatorEmailChangeService
{
    public const OTP_TTL_MINUTES = 10;
    public const OTP_RESEND_COOLDOWN_SECONDS = 60;
    public const OTP_MAX_ATTEMPTS = 5;
    public const RATE_LIMIT = 5;
    public const RATE_DECAY_SECONDS = 600;

    public function initiate(
        Creators $creator,
        User $user,
        string $currentPassword,
        string $newEmail
    ): CreatorEmailChangeRequest {
        if (! Hash::check($currentPassword, (string) $user->password)) {
            throw new RuntimeException('Your current password is incorrect.');
        }

        $oldEmail = strtolower(trim((string) $user->email));
        $normalizedNew = strtolower(trim($newEmail));

        if ($normalizedNew === '' || ! filter_var($normalizedNew, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('Please enter a valid email address.');
        }

        if ($normalizedNew === $oldEmail) {
            throw new RuntimeException('Please enter a different email address from your current one.');
        }

        // Prevent email enumeration: generic message when taken by another account.
        if (User::whereRaw('LOWER(email) = ?', [$normalizedNew])->where('id', '!=', $user->id)->exists()) {
            throw new RuntimeException('Unable to use this email address. Please try another address or contact support.');
        }

        $rateKey = 'creator-email-change:'.$creator->id;
        if (RateLimiter::tooManyAttempts($rateKey, self::RATE_LIMIT)) {
            throw new RuntimeException('Too many email change requests. Please wait a few minutes before trying again.');
        }

        $requiresOldOtp = $creator->isKycApproved();
        $otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        $request = DB::transaction(function () use ($creator, $user, $oldEmail, $normalizedNew, $requiresOldOtp, $otp) {
            CreatorEmailChangeRequest::where('creator_id', $creator->id)
                ->whereNull('completed_at')
                ->whereNull('cancelled_at')
                ->update(['cancelled_at' => now()]);

            return CreatorEmailChangeRequest::create([
                'creator_id' => $creator->id,
                'user_id' => $user->id,
                'old_email' => $oldEmail,
                'new_email' => $normalizedNew,
                'requires_old_email_otp' => $requiresOldOtp,
                'old_otp_hash' => $requiresOldOtp ? $this->hashOtp($otp, $creator->id, 'old', $oldEmail) : null,
                'old_otp_expires_at' => $requiresOldOtp ? now()->addMinutes(self::OTP_TTL_MINUTES) : null,
                'new_otp_hash' => ! $requiresOldOtp ? $this->hashOtp($otp, $creator->id, 'new', $normalizedNew) : null,
                'new_otp_expires_at' => ! $requiresOldOtp ? now()->addMinutes(self::OTP_TTL_MINUTES) : null,
                'last_sent_at' => now(),
            ]);
        });

        RateLimiter::hit($rateKey, self::RATE_DECAY_SECONDS);

        $targetEmail = $requiresOldOtp ? $oldEmail : $normalizedNew;
        $stage = $requiresOldOtp ? 'old' : 'new';

        Mail::to($targetEmail)->send(new CreatorEmailChangeOtpMail(
            $stage,
            $otp,
            $creator->name,
            $normalizedNew,
            self::OTP_TTL_MINUTES,
        ));

        return $request->fresh();
    }

    public function verifyOldEmailOtp(CreatorEmailChangeRequest $request, int $creatorId, string $code): CreatorEmailChangeRequest
    {
        $code = trim($code);
        if (! preg_match('/^\d{6}$/', $code)) {
            throw new RuntimeException('Enter the 6-digit authorization code sent to your current email.');
        }

        $newOtp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        $result = DB::transaction(function () use ($request, $creatorId, $code, $newOtp) {
            $locked = CreatorEmailChangeRequest::whereKey($request->id)->lockForUpdate()->firstOrFail();

            if ((int) $locked->creator_id !== $creatorId || ! $locked->isAwaitingOldOtp()) {
                return ['ok' => false, 'error' => 'This email change request is no longer awaiting old-email authorization.'];
            }

            if (! $locked->old_otp_expires_at || $locked->old_otp_expires_at->isPast()) {
                return ['ok' => false, 'error' => 'The authorization code has expired. Please resend a new code.'];
            }

            if ($locked->old_otp_attempts >= self::OTP_MAX_ATTEMPTS) {
                return ['ok' => false, 'error' => 'Maximum authorization attempts exceeded. Please cancel and start again.'];
            }

            $attempts = $locked->old_otp_attempts + 1;
            $expected = $this->hashOtp($code, $creatorId, 'old', $locked->old_email);

            if (! hash_equals((string) $locked->old_otp_hash, $expected)) {
                $locked->update(['old_otp_attempts' => $attempts]);

                return [
                    'ok' => false,
                    'error' => $attempts >= self::OTP_MAX_ATTEMPTS
                        ? 'Maximum authorization attempts exceeded. Please cancel and start again.'
                        : 'Incorrect authorization code.',
                ];
            }

            $locked->update([
                'old_otp_attempts' => $attempts,
                'old_otp_verified_at' => now(),
                'new_otp_hash' => $this->hashOtp($newOtp, $creatorId, 'new', $locked->new_email),
                'new_otp_expires_at' => now()->addMinutes(self::OTP_TTL_MINUTES),
                'new_otp_attempts' => 0,
                'last_sent_at' => now(),
            ]);

            return ['ok' => true, 'error' => null, 'request' => $locked->fresh()];
        });

        if (! $result['ok']) {
            throw new RuntimeException($result['error']);
        }

        /** @var CreatorEmailChangeRequest $updated */
        $updated = $result['request'];
        $creator = Creators::findOrFail($creatorId);

        Mail::to($updated->new_email)->send(new CreatorEmailChangeOtpMail(
            'new',
            $newOtp,
            $creator->name,
            $updated->new_email,
            self::OTP_TTL_MINUTES,
        ));

        return $updated;
    }

    public function verifyNewEmailOtpAndComplete(
        CreatorEmailChangeRequest $request,
        int $creatorId,
        string $code,
        ?BachsService $bachs = null
    ): Creators {
        $code = trim($code);
        if (! preg_match('/^\d{6}$/', $code)) {
            throw new RuntimeException('Enter the 6-digit verification code sent to your new email.');
        }

        $result = DB::transaction(function () use ($request, $creatorId, $code) {
            $locked = CreatorEmailChangeRequest::whereKey($request->id)->lockForUpdate()->firstOrFail();

            if ((int) $locked->creator_id !== $creatorId || ! $locked->isAwaitingNewOtp()) {
                return ['ok' => false, 'error' => 'This email change request is not ready for new-email verification.'];
            }

            if ($locked->requires_old_email_otp && $locked->old_otp_verified_at === null) {
                return ['ok' => false, 'error' => 'Please verify the code sent to your current email first.'];
            }

            if (! $locked->new_otp_expires_at || $locked->new_otp_expires_at->isPast()) {
                return ['ok' => false, 'error' => 'The verification code has expired. Please resend a new code.'];
            }

            if ($locked->new_otp_attempts >= self::OTP_MAX_ATTEMPTS) {
                return ['ok' => false, 'error' => 'Maximum verification attempts exceeded. Please cancel and start again.'];
            }

            $attempts = $locked->new_otp_attempts + 1;
            $expected = $this->hashOtp($code, $creatorId, 'new', $locked->new_email);

            if (! hash_equals((string) $locked->new_otp_hash, $expected)) {
                $locked->update(['new_otp_attempts' => $attempts]);

                return [
                    'ok' => false,
                    'error' => $attempts >= self::OTP_MAX_ATTEMPTS
                        ? 'Maximum verification attempts exceeded. Please cancel and start again.'
                        : 'Incorrect verification code.',
                ];
            }

            if (User::whereRaw('LOWER(email) = ?', [$locked->new_email])->where('id', '!=', $locked->user_id)->exists()) {
                $locked->update(['cancelled_at' => now()]);
                return ['ok' => false, 'error' => 'Unable to use this email address. Please try another address or contact support.'];
            }

            $user = User::whereKey($locked->user_id)->lockForUpdate()->firstOrFail();
            $creator = Creators::with('bachsAccount')->whereKey($creatorId)->lockForUpdate()->firstOrFail();

            $user->forceFill([
                'email' => $locked->new_email,
                'email_verified_at' => now(),
            ])->save();

            $creatorUpdates = ['email' => $locked->new_email];
            if ($locked->requires_old_email_otp) {
                $creatorUpdates['kyc_verified_email'] = $locked->new_email;
                $creatorUpdates['kyc_email_verified_at'] = now();
            }
            $creator->forceFill($creatorUpdates)->save();

            $locked->update([
                'new_otp_attempts' => $attempts,
                'new_otp_verified_at' => now(),
                'completed_at' => now(),
            ]);

            DB::table('financial_audit_logs')->insert([
                'actor_id' => $user->id,
                'action' => 'creator.email_changed',
                'subject_type' => Creators::class,
                'subject_id' => $creator->id,
                'before' => json_encode(['kyc_verified' => $locked->requires_old_email_otp]),
                'after' => json_encode(['email_updated' => true, 'kyc_verified' => $locked->requires_old_email_otp]),
                'reason' => $locked->requires_old_email_otp
                    ? 'Post-KYC email changed via dual OTP (old + new email)'
                    : 'Pre-KYC email changed via password + new email OTP',
                'ip_address' => app()->runningInConsole() ? null : request()?->ip(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return [
                'ok' => true,
                'error' => null,
                'creator' => $creator->fresh('bachsAccount'),
                'old_email' => $locked->old_email,
                'new_email' => $locked->new_email,
            ];
        });

        if (! $result['ok']) {
            throw new RuntimeException($result['error']);
        }

        /** @var Creators $creator */
        $creator = $result['creator'];

        // Sync updated contact_email on Bachs connected account when present & configured.
        if ($creator->bachsAccount && config('bachs.api_key')) {
            try {
                ($bachs ?? app(BachsService::class))->updateConnectedAccount(
                    $creator->bachsAccount->account_id,
                    ['contact_email' => $result['new_email']],
                    'creator-email-sync-'.$creator->id.'-'.Str::uuid()
                );
            } catch (\Throwable $e) {
                Log::warning('Could not sync updated creator contact_email to Bachs connected account.', [
                    'creator_id' => $creator->id,
                    'account_id' => $creator->bachsAccount->account_id,
                    'message' => $e->getMessage(),
                ]);
            }
        }

        // Always notify the previous email address as a security alert.
        Mail::to($result['old_email'])->send(new CreatorEmailChangedAlertMail(
            $creator->name,
            $result['old_email'],
            $result['new_email'],
        ));

        return $creator;
    }

    public function resendCurrentOtp(CreatorEmailChangeRequest $request, int $creatorId): void
    {
        $otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        [$stage, $targetEmail, $newEmail] = DB::transaction(function () use ($request, $creatorId, $otp) {
            $locked = CreatorEmailChangeRequest::whereKey($request->id)->lockForUpdate()->firstOrFail();

            if ((int) $locked->creator_id !== $creatorId || $locked->completed_at || $locked->cancelled_at) {
                throw new RuntimeException('This email change request is no longer active.');
            }

            if ($locked->last_sent_at && $locked->last_sent_at->gt(now()->subSeconds(self::OTP_RESEND_COOLDOWN_SECONDS))) {
                throw new RuntimeException('Please wait before requesting another code.');
            }

            if ($locked->isAwaitingOldOtp()) {
                $locked->update([
                    'old_otp_hash' => $this->hashOtp($otp, $creatorId, 'old', $locked->old_email),
                    'old_otp_expires_at' => now()->addMinutes(self::OTP_TTL_MINUTES),
                    'old_otp_attempts' => 0,
                    'last_sent_at' => now(),
                ]);

                return ['old', $locked->old_email, $locked->new_email];
            }

            $locked->update([
                'new_otp_hash' => $this->hashOtp($otp, $creatorId, 'new', $locked->new_email),
                'new_otp_expires_at' => now()->addMinutes(self::OTP_TTL_MINUTES),
                'new_otp_attempts' => 0,
                'last_sent_at' => now(),
            ]);

            return ['new', $locked->new_email, $locked->new_email];
        });

        $creator = Creators::findOrFail($creatorId);
        Mail::to($targetEmail)->send(new CreatorEmailChangeOtpMail(
            $stage,
            $otp,
            $creator->name,
            $newEmail,
            self::OTP_TTL_MINUTES,
        ));
    }

    public function cancel(CreatorEmailChangeRequest $request, int $creatorId): void
    {
        CreatorEmailChangeRequest::whereKey($request->id)
            ->where('creator_id', $creatorId)
            ->whereNull('completed_at')
            ->update(['cancelled_at' => now()]);
    }

    private function hashOtp(string $otp, int $creatorId, string $stage, string $email): string
    {
        return hash_hmac(
            'sha256',
            $creatorId.'|'.$stage.'|'.strtolower(trim($email)).'|'.$otp,
            (string) config('app.key')
        );
    }
}
