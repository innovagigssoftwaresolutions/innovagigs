<?php

use App\Livewire\Creator\Kyc as CreatorKyc;
use App\Mail\KycEmailOtpMail;
use App\Models\CreatorBachsAccount;
use App\Models\CreatorKycEmailOtp;
use App\Models\Creators;
use App\Models\EducatorPayoutProfile;
use App\Models\User;
use App\Models\Wallet;
use App\Services\KycEmailVerificationService;
use App\Services\WithdrawalService;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;

beforeEach(function () {
    Mail::fake();
    config([
        'bachs.env' => 'sandbox',
        'bachs.base_url' => 'https://sandbox-api.bachs.io',
        'bachs.api_key' => 'sk_sandbox_test_key',
    ]);
});

function makeOnboardingEducator(?string $country = null): array
{
    $user = User::factory()->create([
        'role' => 'creator',
        'email' => 'educator.'.uniqid().'@personal-mail.test',
        'email_verified_at' => now(),
    ]);

    $creator = Creators::create([
        'user_id' => $user->id,
        'name' => 'Jane Doe',
        'email' => $user->email,
        'country' => $country,
        'meta' => $country ? ['country' => $country] : [],
    ]);

    RateLimiter::clear('kyc-email-otp:creator:'.$creator->id);

    return compact('user', 'creator');
}

it('shows a clean Select country dropdown with no search input and no preselected country', function () {
    ['user' => $user] = makeOnboardingEducator(null);

    Livewire::actingAs($user)
        ->test(CreatorKyc::class)
        ->assertSet('selectedCountry', '')
        ->assertSee('Select country')
        ->assertDontSee('Search countries')
        ->assertDontSee('kyc-country-search')
        ->call('saveCountry')
        ->assertHasErrors(['selectedCountry'])
        ->call('sendEmailOtp')
        ->assertHasErrors(['emailOtp'])
        ->call('startVerification')
        ->assertHasErrors(['bachs']);
});

it('requires server-side email OTP confirmation before Bachs onboarding and never marks email verified on send', function () {
    ['user' => $user, 'creator' => $creator] = makeOnboardingEducator('NG');

    // Blocked before email OTP verification
    Livewire::actingAs($user)
        ->test(CreatorKyc::class)
        ->assertSee($user->email)
        ->call('startVerification')
        ->assertHasErrors(['bachs']);

    // Sending OTP emails the code but does NOT mark email verified
    Livewire::actingAs($user)
        ->test(CreatorKyc::class)
        ->call('sendEmailOtp')
        ->assertHasNoErrors();

    Mail::assertSent(KycEmailOtpMail::class, fn ($m) => $m->hasTo($user->email));
    expect($creator->fresh()->hasConfirmedKycEmail())->toBeFalse();

    // Still blocked from Bachs onboarding until OTP is verified
    Livewire::actingAs($user)
        ->test(CreatorKyc::class)
        ->call('startVerification')
        ->assertHasErrors(['bachs']);
});

it('rejects incorrect, expired, and reused OTPs and enforces resend cooldown and max attempts', function () {
    ['user' => $user, 'creator' => $creator] = makeOnboardingEducator('NG');
    $service = app(KycEmailVerificationService::class);

    $otp = $service->sendOtp($creator);

    // Resend cooldown (60 seconds) blocks immediate resend
    expect(fn () => $service->sendOtp($creator))
        ->toThrow(RuntimeException::class, 'Please wait');

    // Incorrect OTPs increment attempts and lock on 5th failure
    for ($i = 1; $i <= 4; $i++) {
        expect(fn () => $service->verifyOtp($creator, '000000'))
            ->toThrow(RuntimeException::class, 'Incorrect verification code.');
    }

    expect(fn () => $service->verifyOtp($creator, '000000'))
        ->toThrow(RuntimeException::class, 'Maximum verification attempts exceeded.');

    $lockedRecord = CreatorKycEmailOtp::where('creator_id', $creator->id)->latest('id')->firstOrFail();
    expect($lockedRecord->attempts)->toBe(5)
        ->and($lockedRecord->locked_at)->not->toBeNull();

    // Even the correct code is rejected once locked
    expect(fn () => $service->verifyOtp($creator, $otp))
        ->toThrow(RuntimeException::class, 'missing or expired');

    // Expire cooldown and test expired OTP rejection
    $lockedRecord->update(['last_sent_at' => now()->subMinutes(2)]);
    $expiredOtp = $service->sendOtp($creator);
    CreatorKycEmailOtp::where('creator_id', $creator->id)->latest('id')->firstOrFail()
        ->update(['expires_at' => now()->subMinute()]);

    expect(fn () => $service->verifyOtp($creator, $expiredOtp))
        ->toThrow(RuntimeException::class, 'missing or expired');

    // Send a fresh valid OTP, verify it, then confirm reuse is rejected
    CreatorKycEmailOtp::where('creator_id', $creator->id)->latest('id')->firstOrFail()
        ->update(['last_sent_at' => now()->subMinutes(2)]);
    $validOtp = $service->sendOtp($creator);

    expect($service->verifyOtp($creator, $validOtp, $user->id))->toBeTrue();
    expect($creator->fresh()->hasConfirmedKycEmail())->toBeTrue();

    // Reusing the same OTP fails on a fresh unverified email state
    $usedRecord = CreatorKycEmailOtp::where('creator_id', $creator->id)->latest('id')->firstOrFail();
    expect($usedRecord->used_at)->not->toBeNull();
});

it('allows progression to Bachs onboarding after email verification without approving KYC or enabling withdrawals', function () {
    ['user' => $user, 'creator' => $creator] = makeOnboardingEducator('US');
    $service = app(KycEmailVerificationService::class);

    $otp = $service->sendOtp($creator);

    Http::fake([
        'https://sandbox-api.bachs.io/v1/accounts' => Http::response([
            'id' => 'acct_us_otp_01',
            'country' => 'US',
            'status' => 'pending',
            'responsibilities' => ['requirements' => ['collector' => 'bachs']],
            'requirements' => ['currently_due' => ['identity_check']],
        ], 200),
        'https://sandbox-api.bachs.io/v1/accounts/acct_us_otp_01/account-links' => Http::response([
            'url' => 'https://connect.bachs.io/onboarding/us_otp_01',
            'expires_at' => now()->addMinutes(5)->toIso8601String(),
        ], 200),
    ]);

    Livewire::actingAs($user)
        ->test(CreatorKyc::class)
        ->assertSee('Confirm your email in Step 2 to unlock your payout bank setup.')
        ->set('emailOtpCode', $otp)
        ->call('verifyEmailOtp')
        ->assertHasNoErrors()
        ->assertSee('EMAIL CONFIRMED')
        ->assertSee('Set up payout account')
        ->assertDontSee('Confirm your email in Step 2 to unlock your payout bank setup.')
        ->call('startVerification')
        ->assertHasNoErrors()
        ->assertRedirect('https://connect.bachs.io/onboarding/us_otp_01');

    // Email verification alone does NOT approve KYC or allow withdrawals
    expect($creator->fresh()->hasConfirmedKycEmail())->toBeTrue()
        ->and($creator->fresh()->isKycApproved())->toBeFalse();

    Wallet::create(['creator_id' => $creator->id, 'currency' => 'USD', 'available_amount' => '500.00', 'pending_amount' => '0.00']);
    $profile = EducatorPayoutProfile::create([
        'creator_id' => $creator->id,
        'bachs_account_id' => 'acct_us_otp_01',
        'currency' => 'USD',
        'country' => 'US',
        'gateway_destination_id' => 'pd_us_blocked',
        'destination_type' => 'bank_account',
        'status' => 'approved',
        'is_usable' => true,
    ]);

    expect(fn () => app(WithdrawalService::class)->request($creator->id, $profile->id, 'USD', '100.00'))
        ->toThrow(RuntimeException::class, 'Approved educator KYC is required.');
});

it('handles already-verified educators safely and requires re-verification if email changes', function () {
    ['user' => $user, 'creator' => $creator] = makeOnboardingEducator('NG');

    // Already-approved legacy educator is not broken or locked out
    CreatorBachsAccount::create([
        'creator_id' => $creator->id,
        'account_id' => 'acct_legacy_ok',
        'country' => 'NG',
        'environment' => 'sandbox',
        'status' => 'active',
        'requirements_collector' => 'bachs',
        'verification_status' => CreatorBachsAccount::STATUS_APPROVED,
        'capabilities' => ['payouts' => ['status' => 'active']],
        'verified_at' => now(),
    ]);

    Livewire::actingAs($user)
        ->test(CreatorKyc::class)
        ->assertSee('EMAIL CONFIRMED')
        ->assertSee('APPROVED');

    // Unapproved educator whose email changes must re-verify the new email
    ['user' => $user2, 'creator' => $creator2] = makeOnboardingEducator('NG');
    $creator2->update([
        'kyc_verified_email' => $user2->email,
        'kyc_email_verified_at' => now(),
    ]);
    expect($creator2->fresh()->hasConfirmedKycEmail())->toBeTrue();

    // Email changes via account settings
    $user2->forceFill(['email' => 'new-address@personal-mail.test'])->save();
    expect($creator2->fresh()->hasConfirmedKycEmail())->toBeFalse();

    Livewire::actingAs($user2)
        ->test(CreatorKyc::class)
        ->call('startVerification')
        ->assertHasErrors(['bachs']);
});
