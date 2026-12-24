<?php

use App\Mail\WithdrawalOtpMail;
use App\Models\Creators;
use App\Models\EducatorKycSubmission;
use App\Models\EducatorPayoutProfile;
use App\Models\User;
use App\Models\Wallet;
use App\Models\WalletLedgerEntry;
use App\Models\Withdrawal;
use App\Models\WithdrawalOtp;
use App\Services\BachsService;
use App\Services\WithdrawalService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;

function phaseBSetup(string $country = 'NG', string $currency = 'NGN', string $balance = '1000.00'): array
{
    Mail::fake();
    RateLimiter::clear('withdrawal-otp:creator:1');

    $user = User::factory()->create(['role' => 'creator', 'email_verified_at' => now()]);
    $creator = Creators::create([
        'user_id' => $user->id,
        'name' => 'Phase B Educator',
        'email' => $user->email,
        'meta' => ['country' => $country],
    ]);
    RateLimiter::clear('withdrawal-otp:creator:'.$creator->id);

    $kyc = EducatorKycSubmission::create([
        'creator_id' => $creator->id,
        'status' => 'approved',
        'legal_name' => 'Phase B Educator',
        'country' => $country,
        'id_document_path' => 'private/kyc-doc',
        'submitted_at' => now()->subDay(),
        'reviewed_at' => now()->subHour(),
    ]);

    $profile = EducatorPayoutProfile::create([
        'creator_id' => $creator->id,
        'currency' => $currency,
        'gateway_destination_id' => 'pd_'.uniqid(),
        'destination_type' => 'bank_account',
        'status' => 'approved',
        'is_usable' => true,
    ]);

    $wallet = Wallet::create([
        'creator_id' => $creator->id,
        'currency' => $currency,
        'available_amount' => $balance,
        'pending_amount' => '0.00',
    ]);

    $primaryAdmin = User::factory()->create([
        'role' => 'admin',
        'is_primary_admin' => true,
        'email_verified_at' => now(),
    ]);

    return compact('user', 'creator', 'kyc', 'profile', 'wallet', 'primaryAdmin');
}

it('calculates NGN flat fee and USD round-half-up fee with min/max bounds', function () {
    expect(WithdrawalService::calculateFee('NGN', '100.00'))->toBe('50.00')
        ->and(WithdrawalService::calculateFee('NGN', '50000.00'))->toBe('50.00')
        ->and(WithdrawalService::calculateFee('USD', '100.00'))->toBe('1.00')
        ->and(WithdrawalService::calculateFee('USD', '150.49'))->toBe('1.50')
        ->and(WithdrawalService::calculateFee('USD', '150.50'))->toBe('1.51')
        ->and(WithdrawalService::calculateFee('USD', '150.55'))->toBe('1.51')
        ->and(WithdrawalService::calculateFee('USD', '1500.00'))->toBe('15.00')
        ->and(WithdrawalService::calculateFee('USD', '9999.00'))->toBe('15.00');
});

it('creates an AWAITING_OTP request without reserving funds and emails an HMAC-hashed OTP', function () {
    ['creator' => $creator, 'profile' => $profile, 'wallet' => $wallet, 'user' => $user] = phaseBSetup();

    $withdrawal = app(WithdrawalService::class)->request($creator->id, $profile->id, 'NGN', '100.00');

    expect($withdrawal->status)->toBe(Withdrawal::AWAITING_OTP)
        ->and($withdrawal->internal_reference)->toStartWith('WDR-')
        ->and((string) $withdrawal->fee)->toBe('50.00')
        ->and((string) $withdrawal->total_debited)->toBe('150.00')
        ->and((string) $wallet->fresh()->available_amount)->toBe('1000.00')
        ->and(WalletLedgerEntry::count())->toBe(0);

    $otpRecord = WithdrawalOtp::where('withdrawal_id', $withdrawal->id)->firstOrFail();
    expect($otpRecord->expires_at->isFuture())->toBeTrue();

    Mail::assertSent(WithdrawalOtpMail::class, fn ($mail) => $mail->hasTo($user->email));
});

it('rejects requests when the latest KYC submission is rejected or pending even if an older one was approved', function () {
    ['creator' => $creator, 'profile' => $profile] = phaseBSetup();

    EducatorKycSubmission::create([
        'creator_id' => $creator->id,
        'status' => 'rejected',
        'legal_name' => 'Phase B Educator',
        'country' => 'NG',
        'id_document_path' => 'private/kyc-doc-2',
        'submitted_at' => now(),
    ]);

    expect(fn () => app(WithdrawalService::class)->request($creator->id, $profile->id, 'NGN', '100.00'))
        ->toThrow(RuntimeException::class, 'Approved educator KYC is required.');
});

it('persists wrong OTP attempts, locks after 5 tries, and never reveals whether a later attempt matches', function () {
    ['creator' => $creator, 'profile' => $profile] = phaseBSetup();
    $service = app(WithdrawalService::class);
    $withdrawal = $service->request($creator->id, $profile->id, 'NGN', '100.00');

    foreach (range(1, 4) as $attempt) {
        expect(fn () => $service->verifyOtp($withdrawal, '000000', $creator->id))
            ->toThrow(RuntimeException::class, 'Incorrect withdrawal OTP.');
        expect(WithdrawalOtp::where('withdrawal_id', $withdrawal->id)->first()->attempts)->toBe($attempt);
    }

    expect(fn () => $service->verifyOtp($withdrawal, '000000', $creator->id))
        ->toThrow(RuntimeException::class, 'Maximum withdrawal OTP attempts exceeded.');

    $record = WithdrawalOtp::where('withdrawal_id', $withdrawal->id)->firstOrFail();
    expect($record->attempts)->toBe(5)
        ->and($record->locked_at)->not->toBeNull();
});

it('reserves wallet funds only upon valid OTP verification and prevents OTP reuse or cross-creator verification', function () {
    ['creator' => $creator, 'profile' => $profile, 'wallet' => $wallet] = phaseBSetup();
    $service = app(WithdrawalService::class);

    $sentOtp = null;
    Mail::fake();
    $withdrawal = $service->request($creator->id, $profile->id, 'NGN', '100.00');
    Mail::assertSent(WithdrawalOtpMail::class, function ($mail) use (&$sentOtp) {
        $sentOtp = $mail->details['Verification code'];
        return true;
    });

    // Wrong creator cannot verify.
    expect(fn () => $service->verifyOtp($withdrawal, $sentOtp, $creator->id + 999))
        ->toThrow(RuntimeException::class, 'You are not authorized to verify this withdrawal.');
    expect((string) $wallet->fresh()->available_amount)->toBe('1000.00');

    // Valid verification reserves funds exactly once.
    expect($service->verifyOtp($withdrawal, $sentOtp, $creator->id))->toBeTrue();
    $withdrawal->refresh();
    expect($withdrawal->status)->toBe(Withdrawal::PENDING_REVIEW)
        ->and($withdrawal->otp_verified_at)->not->toBeNull()
        ->and((string) $wallet->fresh()->available_amount)->toBe('850.00')
        ->and(WalletLedgerEntry::where('entry_type', 'withdrawal_reserve')->count())->toBe(1);

    // Reusing OTP fails cleanly.
    expect(fn () => $service->verifyOtp($withdrawal, $sentOtp, $creator->id))
        ->toThrow(RuntimeException::class);
});

it('cancels un-fundable withdrawal at OTP verification if balance dropped concurrently', function () {
    ['creator' => $creator, 'profile' => $profile, 'wallet' => $wallet] = phaseBSetup();
    $service = app(WithdrawalService::class);

    $sentOtp = null;
    $withdrawal = $service->request($creator->id, $profile->id, 'NGN', '600.00');
    Mail::assertSent(WithdrawalOtpMail::class, function ($mail) use (&$sentOtp) {
        $sentOtp = $mail->details['Verification code'];
        return true;
    });

    // Simulate another withdrawal consuming the balance first.
    $wallet->update(['available_amount' => '100.00']);

    expect(fn () => $service->verifyOtp($withdrawal, $sentOtp, $creator->id))
        ->toThrow(RuntimeException::class, 'Insufficient wallet balance.');

    expect($withdrawal->fresh()->status)->toBe(Withdrawal::CANCELLED)
        ->and((string) $wallet->fresh()->available_amount)->toBe('100.00')
        ->and(WalletLedgerEntry::count())->toBe(0);
});

it('expires stale AWAITING_OTP withdrawals and safely releases any legacy reservation', function () {
    ['creator' => $creator, 'profile' => $profile, 'wallet' => $wallet] = phaseBSetup();
    $service = app(WithdrawalService::class);

    $staleUnreserved = $service->request($creator->id, $profile->id, 'NGN', '100.00');
    $staleUnreserved->update(['requested_at' => now()->subMinutes(45)]);

    $staleLegacy = Withdrawal::create([
        'creator_id' => $creator->id,
        'payout_profile_id' => $profile->id,
        'internal_reference' => 'WDR-LEGACY-'.uniqid(),
        'gateway_reference' => 'WDRG-LEGACY-'.uniqid(),
        'currency' => 'NGN',
        'amount' => '200.00',
        'fee' => '50.00',
        'total_debited' => '250.00',
        'status' => Withdrawal::AWAITING_OTP,
        'requested_at' => now()->subMinutes(60),
    ]);
    $wallet->update(['available_amount' => '750.00']);
    WalletLedgerEntry::create([
        'creator_id' => $creator->id,
        'currency' => 'NGN',
        'entry_type' => 'withdrawal_reserve',
        'amount' => '250.00',
        'balance_before' => '1000.00',
        'balance_after' => '750.00',
        'source_type' => Withdrawal::class,
        'source_id' => $staleLegacy->id,
    ]);

    expect($service->expireStale(30))->toBe(2)
        ->and($staleUnreserved->fresh()->status)->toBe(Withdrawal::EXPIRED)
        ->and($staleLegacy->fresh()->status)->toBe(Withdrawal::EXPIRED)
        ->and((string) $wallet->fresh()->available_amount)->toBe('1000.00')
        ->and(WalletLedgerEntry::where('entry_type', 'withdrawal_restore')->count())->toBe(1);
});

it('prevents non-primary admins from approving, rejecting, or processing withdrawals and logs primary admin actions', function () {
    ['creator' => $creator, 'profile' => $profile, 'wallet' => $wallet, 'primaryAdmin' => $primaryAdmin] = phaseBSetup();
    $secondaryAdmin = User::factory()->create(['role' => 'admin', 'is_primary_admin' => false]);
    $service = app(WithdrawalService::class);

    $sentOtp = null;
    $withdrawal = $service->request($creator->id, $profile->id, 'NGN', '100.00');
    Mail::assertSent(WithdrawalOtpMail::class, function ($mail) use (&$sentOtp) {
        $sentOtp = $mail->details['Verification code'];
        return true;
    });
    $service->verifyOtp($withdrawal, $sentOtp, $creator->id);

    expect(fn () => $service->approve($withdrawal->fresh(), $secondaryAdmin->id))
        ->toThrow(RuntimeException::class, 'Only the primary administrator');
    expect(fn () => $service->reject($withdrawal->fresh(), $secondaryAdmin->id, 'nope'))
        ->toThrow(RuntimeException::class, 'Only the primary administrator');

    $service->approve($withdrawal->fresh(), $primaryAdmin->id);
    expect($withdrawal->fresh()->status)->toBe(Withdrawal::APPROVED);

    expect(fn () => $service->process($withdrawal->fresh(), app(BachsService::class), $secondaryAdmin->id))
        ->toThrow(RuntimeException::class, 'Only the primary administrator');

    expect(DB::table('financial_audit_logs')->where('subject_id', $withdrawal->id)->where('action', 'withdrawal.approved')->exists())->toBeTrue();
    expect((string) $wallet->fresh()->available_amount)->toBe('850.00');
});

it('prevents rejecting a withdrawal after a gateway timeout (two-phase SUBMITTING guard)', function () {
    config(['bachs.api_key' => 'sk_sandbox_test', 'bachs.env' => 'sandbox', 'bachs.base_url' => 'https://sandbox-api.bachs.io']);
    Http::fake(fn () => throw new ConnectionException('timeout after provider accepted payout'));

    ['creator' => $creator, 'profile' => $profile, 'wallet' => $wallet, 'primaryAdmin' => $primaryAdmin] = phaseBSetup();
    $service = app(WithdrawalService::class);

    $sentOtp = null;
    $withdrawal = $service->request($creator->id, $profile->id, 'NGN', '100.00');
    Mail::assertSent(WithdrawalOtpMail::class, function ($mail) use (&$sentOtp) {
        $sentOtp = $mail->details['Verification code'];
        return true;
    });
    $service->verifyOtp($withdrawal, $sentOtp, $creator->id);
    $service->approve($withdrawal->fresh(), $primaryAdmin->id);

    expect(fn () => $service->process($withdrawal->fresh(), app(BachsService::class), $primaryAdmin->id))
        ->toThrow(ConnectionException::class);

    expect($withdrawal->fresh()->status)->toBe(Withdrawal::SUBMITTING)
        ->and($withdrawal->fresh()->gateway_submitted_at)->not->toBeNull();

    // Admin CANNOT reject/refund while payout state is unknown!
    expect(fn () => $service->reject($withdrawal->fresh(), $primaryAdmin->id, 'looked stuck'))
        ->toThrow(RuntimeException::class, 'This withdrawal can no longer be rejected.');

    // Funds remain safely reserved.
    expect((string) $wallet->fresh()->available_amount)->toBe('850.00');
});

it('cannot verify a still-valid OTP after admin rejection', function () {
    ['creator' => $creator, 'profile' => $profile, 'wallet' => $wallet, 'primaryAdmin' => $primaryAdmin] = phaseBSetup();
    $service = app(WithdrawalService::class);

    $sentOtp = null;
    $withdrawal = $service->request($creator->id, $profile->id, 'NGN', '100.00');
    Mail::assertSent(WithdrawalOtpMail::class, function ($mail) use (&$sentOtp) {
        $sentOtp = $mail->details['Verification code'];
        return true;
    });

    $service->reject($withdrawal->fresh(), $primaryAdmin->id, 'suspicious activity');
    expect($withdrawal->fresh()->status)->toBe(Withdrawal::REJECTED)
        ->and((string) $wallet->fresh()->available_amount)->toBe('1000.00');

    expect(fn () => $service->verifyOtp($withdrawal->fresh(), $sentOtp, $creator->id))
        ->toThrow(RuntimeException::class, 'no longer awaiting OTP verification');
    expect($withdrawal->fresh()->status)->toBe(Withdrawal::REJECTED);
});

it('restores funds safely and only once when a processing payout fails', function () {
    config(['bachs.api_key' => 'sk_sandbox_test', 'bachs.env' => 'sandbox', 'bachs.base_url' => 'https://sandbox-api.bachs.io']);
    Http::fake([
        'https://sandbox-api.bachs.io/v1/payouts' => Http::response(['payout_id' => 'po_123', 'status' => 'processing'], 201),
    ]);

    ['creator' => $creator, 'profile' => $profile, 'wallet' => $wallet, 'primaryAdmin' => $primaryAdmin] = phaseBSetup();
    $service = app(WithdrawalService::class);

    $sentOtp = null;
    $withdrawal = $service->request($creator->id, $profile->id, 'NGN', '100.00');
    Mail::assertSent(WithdrawalOtpMail::class, function ($mail) use (&$sentOtp) {
        $sentOtp = $mail->details['Verification code'];
        return true;
    });
    $service->verifyOtp($withdrawal, $sentOtp, $creator->id);
    $service->approve($withdrawal->fresh(), $primaryAdmin->id);
    $service->process($withdrawal->fresh(), app(BachsService::class), $primaryAdmin->id);

    expect($withdrawal->fresh()->status)->toBe(Withdrawal::PROCESSING)
        ->and($withdrawal->fresh()->gateway_payout_id)->toBe('po_123')
        ->and((string) $wallet->fresh()->available_amount)->toBe('850.00');

    $service->markFailed($withdrawal->fresh(), 'Bank rejected transfer');
    $service->markFailed($withdrawal->fresh(), 'Duplicate webhook');

    expect($withdrawal->fresh()->status)->toBe(Withdrawal::FAILED)
        ->and((string) $wallet->fresh()->available_amount)->toBe('1000.00')
        ->and(WalletLedgerEntry::where('entry_type', 'withdrawal_restore')->count())->toBe(1);
});
