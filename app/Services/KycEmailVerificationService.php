<?php

namespace App\Services;

use App\Mail\KycEmailOtpMail;
use App\Models\CreatorKycEmailOtp;
use App\Models\Creators;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use RuntimeException;

/**
 * Manages time-limited email OTP confirmation for educator KYC onboarding.
 *
 * Security invariants:
 * - Always binds OTPs to the educator's registered personal email (never client input).
 * - Sending an OTP never marks the email as verified.
 * - Failed attempt counters and lockouts always persist outside rollbacks.
 * - Email verification is strictly separate from Bachs KYC approval.
 * - Never reveals whether an email belongs to another account.
 */
class KycEmailVerificationService
{
    public const OTP_TTL_MINUTES = 10;
    public const OTP_RESEND_COOLDOWN_SECONDS = 60;
    public const OTP_MAX_ATTEMPTS = 5;
    public const OTP_RATE_LIMIT = 5;
    public const OTP_RATE_DECAY_SECONDS = 600;

    public function sendOtp(Creators $creator): string
    {
        $creator = $creator->fresh(['user']) ?? $creator;
        $email = $creator->personalEmail();

        if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('A valid registered email address is required before sending a verification code.');
        }

        if ($creator->hasConfirmedKycEmail()) {
            throw new RuntimeException('Your current email address is already confirmed.');
        }

        $rateKey = 'kyc-email-otp:creator:'.$creator->id;
        if (RateLimiter::tooManyAttempts($rateKey, self::OTP_RATE_LIMIT)) {
            throw new RuntimeException('Too many verification code requests. Please wait a few minutes before trying again.');
        }

        $otp = DB::transaction(function () use ($creator, $email) {
            $latest = CreatorKycEmailOtp::where('creator_id', $creator->id)
                ->lockForUpdate()
                ->latest('id')
                ->first();

            if ($latest && $latest->last_sent_at->gt(now()->subSeconds(self::OTP_RESEND_COOLDOWN_SECONDS))) {
                throw new RuntimeException('Please wait before requesting another verification code.');
            }

            $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

            CreatorKycEmailOtp::where('creator_id', $creator->id)
                ->whereNull('used_at')
                ->update(['used_at' => now()]);

            CreatorKycEmailOtp::create([
                'creator_id' => $creator->id,
                'email' => strtolower($email),
                'otp_hash' => $this->hashOtp($code, $creator->id, $email),
                'expires_at' => now()->addMinutes(self::OTP_TTL_MINUTES),
                'attempts' => 0,
                'last_sent_at' => now(),
            ]);

            return $code;
        });

        RateLimiter::hit($rateKey, self::OTP_RATE_DECAY_SECONDS);

        Mail::to($email)->send(new KycEmailOtpMail(
            $otp,
            $creator->name,
            self::OTP_TTL_MINUTES,
        ));

        return $otp;
    }

    public function verifyOtp(Creators $creator, string $otp, ?int $actorId = null): bool
    {
        $creator = $creator->fresh(['user']) ?? $creator;
        $currentEmail = strtolower($creator->personalEmail());
        $code = trim($otp);

        if (! preg_match('/^\d{6}$/', $code)) {
            throw new RuntimeException('Enter the 6-digit verification code sent to your email.');
        }

        $result = DB::transaction(function () use ($creator, $currentEmail, $code, $actorId) {
            $lockedCreator = Creators::with('user')->whereKey($creator->id)->lockForUpdate()->firstOrFail();

            if ($lockedCreator->hasConfirmedKycEmail()) {
                return ['ok' => true, 'error' => null];
            }

            $record = CreatorKycEmailOtp::where('creator_id', $lockedCreator->id)
                ->whereNull('used_at')
                ->whereNull('locked_at')
                ->where('expires_at', '>', now())
                ->lockForUpdate()
                ->latest('id')
                ->first();

            if (! $record) {
                return ['ok' => false, 'error' => 'The verification code is missing or expired. Please request a new code.'];
            }

            if (strtolower($record->email) !== $currentEmail) {
                $record->update(['used_at' => now()]);
                return ['ok' => false, 'error' => 'Your email address changed. Please request a new verification code.'];
            }

            if ($record->attempts >= self::OTP_MAX_ATTEMPTS) {
                $record->update(['locked_at' => now()]);
                return ['ok' => false, 'error' => 'Maximum verification attempts exceeded. Please request a new code.'];
            }

            $newAttempts = $record->attempts + 1;
            $expectedHash = $this->hashOtp($code, $lockedCreator->id, $currentEmail);

            if (! hash_equals($record->otp_hash, $expectedHash)) {
                $updates = ['attempts' => $newAttempts];
                if ($newAttempts >= self::OTP_MAX_ATTEMPTS) {
                    $updates['locked_at'] = now();
                    $record->update($updates);
                    return ['ok' => false, 'error' => 'Maximum verification attempts exceeded. Please request a new code.'];
                }

                $record->update($updates);
                return ['ok' => false, 'error' => 'Incorrect verification code.'];
            }

            $record->update([
                'attempts' => $newAttempts,
                'used_at' => now(),
            ]);

            $lockedCreator->update([
                'kyc_verified_email' => $currentEmail,
                'kyc_email_verified_at' => now(),
            ]);

            if ($lockedCreator->user && $lockedCreator->user->email_verified_at === null) {
                $lockedCreator->user->forceFill(['email_verified_at' => now()])->save();
            }

            DB::table('financial_audit_logs')->insert([
                'actor_id' => $actorId ?? $lockedCreator->user_id,
                'action' => 'kyc.email_verified',
                'subject_type' => Creators::class,
                'subject_id' => $lockedCreator->id,
                'before' => null,
                'after' => json_encode(['email_verified' => true]),
                'reason' => 'Educator confirmed personal email via OTP during KYC onboarding',
                'ip_address' => app()->runningInConsole() ? null : request()?->ip(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return ['ok' => true, 'error' => null];
        });

        if (! $result['ok']) {
            throw new RuntimeException($result['error']);
        }

        return true;
    }

    private function hashOtp(string $otp, int $creatorId, string $email): string
    {
        return hash_hmac(
            'sha256',
            $creatorId.'|'.strtolower(trim($email)).'|'.$otp,
            (string) config('app.key')
        );
    }
}
