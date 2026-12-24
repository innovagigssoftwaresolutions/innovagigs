<?php

use App\Livewire\Creator\Profile as CreatorProfile;
use App\Mail\CreatorEmailChangedAlertMail;
use App\Mail\CreatorEmailChangeOtpMail;
use App\Models\CreatorBachsAccount;
use App\Models\CreatorEmailChangeRequest;
use App\Models\Creators;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;

beforeEach(function () {
    Mail::fake();
    config([
        'bachs.env' => 'sandbox',
        'bachs.base_url' => 'https://sandbox-api.bachs.io',
        'bachs.api_key' => 'sk_sandbox_test_key',
    ]);
});

it('lets a pre-KYC educator change email with current password + new email OTP and alerts the old email', function () {
    $otherUser = User::factory()->create(['email' => 'taken@example.test']);
    $user = User::factory()->create([
        'role' => 'creator',
        'email' => 'old.prekyc@example.test',
        'password' => Hash::make('SecretPass123!'),
        'email_verified_at' => now(),
    ]);
    $creator = Creators::create([
        'user_id' => $user->id,
        'name' => 'Pre KYC Educator',
        'email' => $user->email,
        'country' => 'NG',
        'kyc_verified_email' => $user->email,
        'kyc_email_verified_at' => now(),
    ]);

    // Wrong password rejected
    Livewire::actingAs($user)
        ->test(CreatorProfile::class)
        ->set('newEmail', 'new.prekyc@example.test')
        ->set('currentPasswordForEmail', 'WrongPass!')
        ->call('startEmailChange')
        ->assertHasErrors(['emailChange']);

    // Already-taken email returns generic error (no enumeration)
    Livewire::actingAs($user)
        ->test(CreatorProfile::class)
        ->set('newEmail', $otherUser->email)
        ->set('currentPasswordForEmail', 'SecretPass123!')
        ->call('startEmailChange')
        ->assertHasErrors(['emailChange']);

    // Valid initiation sends OTP directly to NEW email (no old-email OTP required before KYC)
    $capturedNewOtp = null;
    Mail::fake();
    Livewire::actingAs($user)
        ->test(CreatorProfile::class)
        ->set('newEmail', 'new.prekyc@example.test')
        ->set('currentPasswordForEmail', 'SecretPass123!')
        ->call('startEmailChange')
        ->assertHasNoErrors();

    Mail::assertSent(CreatorEmailChangeOtpMail::class, function (CreatorEmailChangeOtpMail $mail) use (&$capturedNewOtp) {
        $capturedNewOtp = $mail->details['Verification code'] ?? null;
        return $mail->hasTo('new.prekyc@example.test');
    });

    expect($capturedNewOtp)->not->toBeNull();

    // Wrong OTP rejected
    Livewire::actingAs($user)
        ->test(CreatorProfile::class)
        ->set('newEmailOtp', '000000')
        ->call('verifyNewEmailOtp')
        ->assertHasErrors(['newEmailOtp']);

    // Correct OTP completes email change and alerts the old email
    Livewire::actingAs($user)
        ->test(CreatorProfile::class)
        ->set('newEmailOtp', $capturedNewOtp)
        ->call('verifyNewEmailOtp')
        ->assertHasNoErrors();

    expect($user->fresh()->email)->toBe('new.prekyc@example.test')
        ->and($creator->fresh()->email)->toBe('new.prekyc@example.test')
        ->and($creator->fresh()->hasConfirmedKycEmail())->toBeFalse(); // Must confirm new email for KYC

    Mail::assertSent(CreatorEmailChangedAlertMail::class, fn ($m) => $m->hasTo('old.prekyc@example.test'));
    expect(DB::table('financial_audit_logs')->where('action', 'creator.email_changed')->exists())->toBeTrue();
});

it('requires dual OTP (old email then new email) for KYC-verified educators and syncs Bachs contact_email', function () {
    $user = User::factory()->create([
        'role' => 'creator',
        'email' => 'old.verified@example.test',
        'password' => Hash::make('SecretPass123!'),
        'email_verified_at' => now(),
    ]);
    $creator = Creators::create([
        'user_id' => $user->id,
        'name' => 'Verified Educator',
        'email' => $user->email,
        'country' => 'US',
        'kyc_verified_email' => $user->email,
        'kyc_email_verified_at' => now(),
    ]);
    CreatorBachsAccount::create([
        'creator_id' => $creator->id,
        'account_id' => 'acct_email_sync_01',
        'country' => 'US',
        'environment' => 'sandbox',
        'status' => 'active',
        'verification_status' => CreatorBachsAccount::STATUS_APPROVED,
        'capabilities' => ['payouts' => ['status' => 'active']],
        'verified_at' => now(),
    ]);

    Http::fake([
        'https://sandbox-api.bachs.io/v1/accounts/acct_email_sync_01' => Http::response([
            'id' => 'acct_email_sync_01',
            'contact_email' => 'new.verified@example.test',
        ], 200),
    ]);

    // Step 1: initiation sends authorization OTP to OLD email ONLY
    $oldOtp = null;
    Livewire::actingAs($user)
        ->test(CreatorProfile::class)
        ->set('newEmail', 'new.verified@example.test')
        ->set('currentPasswordForEmail', 'SecretPass123!')
        ->call('startEmailChange')
        ->assertHasNoErrors();

    Mail::assertSent(CreatorEmailChangeOtpMail::class, function (CreatorEmailChangeOtpMail $mail) use (&$oldOtp) {
        $oldOtp = $mail->details['Authorization code'] ?? null;
        return $mail->hasTo('old.verified@example.test');
    });
    Mail::assertNotSent(CreatorEmailChangeOtpMail::class, fn ($m) => $m->hasTo('new.verified@example.test'));

    // Cannot skip straight to new email OTP verification
    Livewire::actingAs($user)
        ->test(CreatorProfile::class)
        ->set('newEmailOtp', '123456')
        ->call('verifyNewEmailOtp')
        ->assertHasErrors(['newEmailOtp']);

    // Step 2: verify old email OTP -> sends verification OTP to NEW email
    $newOtp = null;
    Livewire::actingAs($user)
        ->test(CreatorProfile::class)
        ->set('oldEmailOtp', $oldOtp)
        ->call('verifyOldEmailOtp')
        ->assertHasNoErrors();

    Mail::assertSent(CreatorEmailChangeOtpMail::class, function (CreatorEmailChangeOtpMail $mail) use (&$newOtp) {
        if ($mail->hasTo('new.verified@example.test')) {
            $newOtp = $mail->details['Verification code'] ?? null;
            return true;
        }
        return false;
    });
    expect($newOtp)->not->toBeNull();

    // Step 3: verify new email OTP -> completes update, syncs Bachs contact_email, alerts old email
    Livewire::actingAs($user)
        ->test(CreatorProfile::class)
        ->set('newEmailOtp', $newOtp)
        ->call('verifyNewEmailOtp')
        ->assertHasNoErrors();

    expect($user->fresh()->email)->toBe('new.verified@example.test')
        ->and($creator->fresh()->email)->toBe('new.verified@example.test')
        ->and($creator->fresh()->kyc_verified_email)->toBe('new.verified@example.test');

    Http::assertSent(function (\Illuminate\Http\Client\Request $request) {
        return $request->url() === 'https://sandbox-api.bachs.io/v1/accounts/acct_email_sync_01'
            && ($request->data()['contact_email'] ?? null) === 'new.verified@example.test';
    });

    Mail::assertSent(CreatorEmailChangedAlertMail::class, fn ($m) => $m->hasTo('old.verified@example.test'));
});
