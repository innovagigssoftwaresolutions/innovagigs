<?php

use App\Livewire\Admin\Kyc\Index as AdminKycIndex;
use App\Livewire\Creator\Kyc as CreatorKyc;
use App\Livewire\Creator\Profile as CreatorProfile;
use App\Models\CreatorBachsAccount;
use App\Models\Creators;
use App\Models\EducatorKycSubmission;
use App\Models\EducatorPayoutProfile;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

function phaseDSetup(?string $country = 'NG'): array
{
    Storage::fake('local');
    Storage::fake('public');

    config([
        'bachs.env' => 'sandbox',
        'bachs.base_url' => 'https://sandbox-api.bachs.io',
        'bachs.api_key' => 'sk_sandbox_test_key',
    ]);

    $user = User::factory()->create(['role' => 'creator', 'email_verified_at' => now()]);
    $creator = Creators::create([
        'user_id' => $user->id,
        'name' => 'KYC Educator',
        'email' => $user->email,
        'country' => $country,
        'meta' => $country ? ['country' => $country] : [],
    ]);

    $primaryAdmin = User::factory()->create([
        'role' => 'admin',
        'is_primary_admin' => true,
        'email_verified_at' => now(),
    ]);

    $secondaryAdmin = User::factory()->create([
        'role' => 'admin',
        'is_primary_admin' => false,
        'email_verified_at' => now(),
    ]);

    return compact('user', 'creator', 'primaryAdmin', 'secondaryAdmin');
}

it('requires explicit country selection and starts Bachs hosted KYC without storing local ID documents', function () {
    ['user' => $user, 'creator' => $creator] = phaseDSetup(null);

    Http::fake([
        'https://sandbox-api.bachs.io/v1/accounts' => Http::response([
            'id' => 'acct_ng_123',
            'country' => 'NG',
            'status' => 'pending',
            'responsibilities' => ['requirements' => ['collector' => 'bachs']],
            'requirements' => ['currently_due' => ['identity_verification']],
        ], 200),
        'https://sandbox-api.bachs.io/v1/accounts/acct_ng_123/account-links' => Http::response([
            'url' => 'https://connect.bachs.io/onboarding/tok_123',
            'expires_at' => now()->addHour()->toIso8601String(),
        ], 200),
    ]);

    // Country missing blocks starting verification
    Livewire::actingAs($user)
        ->test(CreatorKyc::class)
        ->assertSet('selectedCountry', '')
        ->call('startVerification')
        ->assertHasErrors(['bachs']);

    // Selecting NG requires email OTP confirmation before Bachs verification
    \Illuminate\Support\Facades\Mail::fake();
    Livewire::actingAs($user)
        ->test(CreatorKyc::class)
        ->set('selectedCountry', 'NG')
        ->call('saveCountry')
        ->assertHasNoErrors()
        ->call('startVerification')
        ->assertHasErrors(['bachs']);

    $otp = app(\App\Services\KycEmailVerificationService::class)->sendOtp($creator->fresh());

    Livewire::actingAs($user)
        ->test(CreatorKyc::class)
        ->set('emailOtpCode', $otp)
        ->call('verifyEmailOtp')
        ->assertHasNoErrors()
        ->call('startVerification')
        ->assertHasNoErrors()
        ->assertSet('activeVerificationUrl', 'https://connect.bachs.io/onboarding/tok_123');

    $account = CreatorBachsAccount::where('creator_id', $creator->id)->firstOrFail();
    expect($account->account_id)->toBe('acct_ng_123')
        ->and($account->country)->toBe('NG')
        ->and($account->requirements_collector)->toBe('bachs')
        ->and($creator->fresh()->country)->toBe('NG');

    // Strictly verify New Connect API Option A (Marketplace) payload shape
    Http::assertSent(function (\Illuminate\Http\Client\Request $request) use ($user) {
        if ($request->url() !== 'https://sandbox-api.bachs.io/v1/accounts') {
            return false;
        }
        $body = $request->data();

        return ($body['contact_email'] ?? null) === $user->email
            && ! array_key_exists('email', $body)
            && ($body['country'] ?? null) === 'NG'
            && ($body['dashboard'] ?? null) === 'none'
            && ($body['entity_type'] ?? null) === 'individual'
            && ($body['responsibilities']['losses']['collector'] ?? null) === 'platform'
            && ($body['responsibilities']['fees']['collector'] ?? null) === 'platform'
            && ($body['capabilities']['payouts']['requested'] ?? null) === true
            && ($body['capabilities']['platform_transfers']['requested'] ?? null) === true;
    });
});

it('blocks payout destinations before KYC approval and restricts US educators to USD', function () {
    ['user' => $user, 'creator' => $creator] = phaseDSetup('US');

    // Before KYC approval, adding a payout destination is blocked server-side
    Livewire::actingAs($user)
        ->test(CreatorKyc::class)
        ->set('payoutCurrency', 'USD')
        ->set('accountName', 'US Educator')
        ->set('bankName', 'Mercury Bank')
        ->set('accountNumber', '123456789')
        ->call('addPayoutDestination')
        ->assertHasErrors(['payout']);

    expect(EducatorPayoutProfile::count())->toBe(0);

    // Approve Bachs KYC for US educator
    CreatorBachsAccount::create([
        'creator_id' => $creator->id,
        'account_id' => 'acct_us_123',
        'country' => 'US',
        'environment' => 'sandbox',
        'status' => 'active',
        'requirements_collector' => 'bachs',
        'verification_status' => CreatorBachsAccount::STATUS_APPROVED,
        'capabilities' => ['payouts' => 'active'],
        'verified_at' => now(),
    ]);

    Http::fake([
        'https://sandbox-api.bachs.io/v1/payouts/destinations' => Http::response([
            'id' => 'pd_us_usd_ok',
            'currency' => 'USD',
            'country' => 'US',
            'type' => 'bank_account',
            'status' => 'pending',
            'is_usable' => false,
            'bank_name' => 'Mercury Bank',
        ], 200),
    ]);

    // NGN is blocked for US educator
    Livewire::actingAs($user)
        ->test(CreatorKyc::class)
        ->set('payoutCurrency', 'NGN')
        ->set('accountName', 'US Educator')
        ->set('bankName', 'Mercury Bank')
        ->set('accountNumber', '123456789')
        ->set('bankCode', '044')
        ->call('addPayoutDestination')
        ->assertHasErrors(['payoutCurrency']);

    // USD succeeds via Bachs API and respects Bachs' pending status (never self-approves)
    Livewire::actingAs($user)
        ->test(CreatorKyc::class)
        ->set('payoutCurrency', 'USD')
        ->set('destinationType', 'bank_account')
        ->set('accountName', 'KYC Educator')
        ->set('bankName', 'Mercury Bank')
        ->set('accountNumber', '123456789')
        ->set('routingNumber', '021000021')
        ->call('addPayoutDestination')
        ->assertHasNoErrors();

    $profile = EducatorPayoutProfile::where('creator_id', $creator->id)->firstOrFail();
    expect($profile->currency)->toBe('USD')
        ->and($profile->bachs_account_id)->toBe('acct_us_123')
        ->and($profile->status)->toBe('pending')
        ->and($profile->is_usable)->toBeFalse();
});

it('restricts KYC review, legacy document downloads, and payout approval to the primary admin', function () {
    ['user' => $user, 'creator' => $creator, 'primaryAdmin' => $primaryAdmin, 'secondaryAdmin' => $secondaryAdmin] = phaseDSetup('NG');

    $path = "kyc-documents/{$creator->id}/id.pdf";
    Storage::disk('local')->put($path, 'PDF-DATA');

    $submission = EducatorKycSubmission::create([
        'creator_id' => $creator->id,
        'provider' => 'manual',
        'status' => 'pending',
        'legal_name' => 'KYC Educator',
        'country' => 'NG',
        'id_type' => 'national_id',
        'id_document_number' => 'ID999',
        'id_document_path' => $path,
        'submitted_at' => now(),
    ]);

    $payout = EducatorPayoutProfile::create([
        'creator_id' => $creator->id,
        'currency' => 'NGN',
        'gateway_destination_id' => 'pd_ng_review',
        'destination_type' => 'bank_account',
        'status' => 'pending',
        'is_usable' => false,
    ]);

    // Secondary admin is blocked (403).
    $this->actingAs($secondaryAdmin)->get(route('admin.kyc.index'))->assertForbidden();
    $this->actingAs($secondaryAdmin)->get(route('admin.kyc.document', [$submission->id, 'id']))->assertForbidden();

    // Primary admin can download and approve both.
    $this->actingAs($primaryAdmin)
        ->get(route('admin.kyc.document', [$submission->id, 'id']))
        ->assertOk()
        ->assertHeader('X-Content-Type-Options', 'nosniff');

    Livewire::actingAs($primaryAdmin)
        ->test(AdminKycIndex::class)
        ->call('approveKyc', $submission->id)
        ->call('approvePayoutProfile', $payout->id);

    expect($submission->fresh()->status)->toBe('approved')
        ->and($payout->fresh()->status)->toBe('approved')
        ->and($payout->fresh()->is_usable)->toBeTrue()
        ->and(DB::table('financial_audit_logs')->where('action', 'kyc.approved')->exists())->toBeTrue()
        ->and(DB::table('financial_audit_logs')->where('action', 'payout_profile.approved')->exists())->toBeTrue();

    // Profile country is now locked after KYC approval!
    Livewire::actingAs($user)
        ->test(CreatorProfile::class)
        ->set('country', 'US')
        ->call('save')
        ->assertHasErrors(['country']);

    expect($creator->fresh()->countryCode())->toBe('NG');
});
