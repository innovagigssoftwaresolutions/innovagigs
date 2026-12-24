<?php

use App\Jobs\ProcessBachsWebhookJob;
use App\Jobs\ReconcileWithdrawalsJob;
use App\Livewire\Creator\Kyc as CreatorKyc;
use App\Livewire\Creator\Withdrawals as CreatorWithdrawals;
use App\Models\CreatorBachsAccount;
use App\Models\Creators;
use App\Models\EducatorPayoutProfile;
use App\Models\PaymentWebhookEvent;
use App\Models\User;
use App\Models\Wallet;
use App\Models\Withdrawal;
use App\Services\BachsKycService;
use App\Services\BachsService;
use App\Services\WithdrawalService;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;

beforeEach(function () {
    config([
        'bachs.env' => 'sandbox',
        'bachs.base_url' => 'https://sandbox-api.bachs.io',
        'bachs.api_key' => 'sk_sandbox_test_key',
        'bachs.webhook_secret' => 'whsec_test_secret',
    ]);
});

function makeEducator(?string $country = null): array
{
    $user = User::factory()->create(['role' => 'creator', 'email_verified_at' => now()]);
    $creator = Creators::create([
        'user_id' => $user->id,
        'name' => 'Test Educator',
        'email' => $user->email,
        'country' => $country,
        'meta' => $country ? ['country' => $country] : [],
    ]);

    return compact('user', 'creator');
}

it('supports Nigerian, US, and UK educators while blocking unsupported countries cleanly', function () {
    // 1. US educator: no BVN/NIN asked, USD only
    ['user' => $usUser, 'creator' => $usCreator] = makeEducator('US');
    Livewire::actingAs($usUser)
        ->test(CreatorKyc::class)
        ->assertSee('United States')
        ->assertSee('USD wallet only');

    // 2. UK educator (other Bachs-supported country): USD only
    ['user' => $ukUser, 'creator' => $ukCreator] = makeEducator('GB');
    $ukCreator->update([
        'kyc_verified_email' => $ukUser->email,
        'kyc_email_verified_at' => now(),
    ]);
    Http::fake([
        'https://sandbox-api.bachs.io/v1/accounts' => Http::response([
            'id' => 'acct_gb_001',
            'country' => 'GB',
            'status' => 'pending',
            'responsibilities' => ['requirements' => ['collector' => 'bachs']],
        ], 200),
        'https://sandbox-api.bachs.io/v1/accounts/acct_gb_001/account-links' => Http::response([
            'url' => 'https://connect.bachs.io/onboarding/gb_001',
            'expires_at' => now()->addHour()->toIso8601String(),
        ], 200),
    ]);

    Livewire::actingAs($ukUser)
        ->test(CreatorKyc::class)
        ->call('startVerification')
        ->assertHasNoErrors()
        ->assertSet('activeVerificationUrl', 'https://connect.bachs.io/onboarding/gb_001');

    expect($ukCreator->fresh()->bachsAccount->country)->toBe('GB');

    // Verify non-NG Option A accounts request payouts (international) + platform_transfers
    Http::assertSent(function (\Illuminate\Http\Client\Request $request) use ($ukUser) {
        if ($request->url() !== 'https://sandbox-api.bachs.io/v1/accounts') {
            return false;
        }
        $body = $request->data();

        return ($body['contact_email'] ?? null) === $ukUser->email
            && ($body['country'] ?? null) === 'GB'
            && ($body['dashboard'] ?? null) === 'none'
            && ($body['responsibilities']['losses']['collector'] ?? null) === 'platform'
            && ($body['responsibilities']['fees']['collector'] ?? null) === 'platform'
            && ($body['capabilities']['payouts']['requested'] ?? null) === true
            && ($body['capabilities']['payouts']['international'] ?? null) === true
            && ($body['capabilities']['platform_transfers']['requested'] ?? null) === true;
    });

    // 3. Unsupported country (IN): explains limitation and blocks onboarding
    ['user' => $inUser] = makeEducator('IN');
    Livewire::actingAs($inUser)
        ->test(CreatorKyc::class)
        ->assertSee('Payouts are not yet available in this country.')
        ->call('startVerification')
        ->assertHasErrors(['bachs']);
});

it('allows country change before approval, blocks casual change after approval, and flags country mismatch', function () {
    ['user' => $user, 'creator' => $creator] = makeEducator('NG');

    // Before approval & before Bachs account: changing country to US succeeds
    Livewire::actingAs($user)
        ->test(CreatorKyc::class)
        ->set('selectedCountry', 'US')
        ->call('saveCountry')
        ->assertHasNoErrors();

    expect($creator->fresh()->country)->toBe('US')
        ->and($creator->fresh()->countryCode())->toBe('US');

    // Create approved Bachs account in US
    $account = CreatorBachsAccount::create([
        'creator_id' => $creator->id,
        'account_id' => 'acct_us_lock',
        'country' => 'US',
        'environment' => 'sandbox',
        'status' => 'active',
        'requirements_collector' => 'bachs',
        'verification_status' => CreatorBachsAccount::STATUS_APPROVED,
        'capabilities' => ['payouts' => 'active'],
        'verified_at' => now(),
    ]);

    // After approval: casual change is blocked
    expect(fn () => app(BachsKycService::class)->selectCountry($creator->fresh(), 'NG', $user->id))
        ->toThrow(RuntimeException::class, 'locked');

    // Controlled country-change request sets reconciliation flag and blocks withdrawals
    Livewire::actingAs($user)
        ->test(CreatorKyc::class)
        ->set('requestedCountry', 'GB')
        ->set('countryChangeReason', 'Relocated permanently to London.')
        ->call('submitCountryChangeRequest')
        ->assertHasNoErrors();

    $creator->refresh();
    expect($creator->country_reconciliation_required)->toBeTrue()
        ->and($creator->country_change_requested_to)->toBe('GB')
        ->and($creator->country)->toBe('US'); // Country NOT casually changed!

    $profile = EducatorPayoutProfile::create([
        'creator_id' => $creator->id,
        'bachs_account_id' => 'acct_us_lock',
        'currency' => 'USD',
        'country' => 'US',
        'gateway_destination_id' => 'pd_us_01',
        'destination_type' => 'bank_account',
        'status' => 'approved',
        'is_usable' => true,
    ]);
    Wallet::create(['creator_id' => $creator->id, 'currency' => 'USD', 'available_amount' => '500.00', 'pending_amount' => '0.00']);

    expect(fn () => app(WithdrawalService::class)->request($creator->id, $profile->id, 'USD', '100.00'))
        ->toThrow(RuntimeException::class, 'reconciled');
});

it('handles Bachs verification states, failed API requests, expired links, and redirect without approval', function () {
    ['user' => $user, 'creator' => $creator] = makeEducator('NG');

    $account = CreatorBachsAccount::create([
        'creator_id' => $creator->id,
        'account_id' => 'acct_states_01',
        'country' => 'NG',
        'environment' => 'sandbox',
        'status' => 'pending',
        'requirements_collector' => 'bachs',
        'verification_status' => CreatorBachsAccount::STATUS_WAITING_FOR_YOU,
        'onboarding_url' => 'https://connect.bachs.io/onboarding/expired',
        'onboarding_url_expires_at' => now()->subMinutes(10),
    ]);

    // Expired link shows EXPIRED status
    Livewire::actingAs($user)
        ->test(CreatorKyc::class)
        ->assertSee('EXPIRED');

    // Redirect back (?returned=1) queries Bachs; if Bachs says pending/in_review, educator is NOT approved
    Http::fake([
        'https://sandbox-api.bachs.io/v1/accounts/acct_states_01' => Http::response([
            'id' => 'acct_states_01',
            'country' => 'NG',
            'status' => 'pending',
            'verification_status' => 'in_review',
            'requirements' => ['pending_verification' => ['identity_document']],
        ], 200),
    ]);

    $this->actingAs($user)->get(route('creator.kyc', ['returned' => 1]))
        ->assertOk()
        ->assertSee('IN REVIEW');

    expect($creator->fresh()->isKycApproved())->toBeFalse();

    // Action required
    app(BachsKycService::class)->syncAccountStatus($creator->fresh(), [
        'id' => 'acct_states_01',
        'country' => 'NG',
        'status' => 'pending',
        'requirements' => ['currently_due' => ['selfie_verification']],
    ]);
    expect($account->fresh()->verification_status)->toBe(CreatorBachsAccount::STATUS_ACTION_REQUIRED);

    // Declined
    app(BachsKycService::class)->syncAccountStatus($creator->fresh(), [
        'id' => 'acct_states_01',
        'country' => 'NG',
        'status' => 'rejected',
        'verification_status' => 'declined',
        'requirements' => ['disabled_reason' => 'rejected.fraud'],
    ]);
    expect($account->fresh()->verification_status)->toBe(CreatorBachsAccount::STATUS_DECLINED);
});

it('handles failed Bachs API requests gracefully without approving the educator', function () {
    ['user' => $user, 'creator' => $creator] = makeEducator('NG');

    CreatorBachsAccount::create([
        'creator_id' => $creator->id,
        'account_id' => 'acct_err_01',
        'country' => 'NG',
        'environment' => 'sandbox',
        'status' => 'pending',
        'requirements_collector' => 'bachs',
        'verification_status' => CreatorBachsAccount::STATUS_WAITING_FOR_YOU,
    ]);

    Http::fake([
        'https://sandbox-api.bachs.io/v1/accounts/acct_err_01' => Http::response(['error_code' => 'SERVER_ERROR'], 500),
    ]);

    Livewire::actingAs($user)
        ->test(CreatorKyc::class)
        ->call('refreshStatus')
        ->assertHasErrors(['bachs']);

    expect($creator->fresh()->isKycApproved())->toBeFalse();
});

it('processes account.updated and payout_destination webhooks to update KYC and destination status', function () {
    ['creator' => $creator] = makeEducator('NG');

    CreatorBachsAccount::create([
        'creator_id' => $creator->id,
        'account_id' => 'acct_wh_01',
        'country' => 'NG',
        'environment' => 'sandbox',
        'status' => 'pending',
        'requirements_collector' => 'bachs',
        'verification_status' => CreatorBachsAccount::STATUS_IN_REVIEW,
    ]);

    $acctEvent = PaymentWebhookEvent::create([
        'event_id' => 'evt_acct_01',
        'event_type' => 'account.updated',
        'payload' => [
            'account' => 'acct_wh_01',
            'data' => [
                'id' => 'acct_wh_01',
                'country' => 'NG',
                'status' => 'active',
                'verification_status' => 'verified',
                'capabilities' => ['payouts' => 'active'],
                'requirements' => ['currently_due' => [], 'past_due' => [], 'pending_verification' => []],
            ],
        ],
        'signature_valid' => true,
        'received_at' => now(),
    ]);

    (new ProcessBachsWebhookJob($acctEvent->id))->handle(app(\App\Services\PaymentFinalizer::class));
    expect($creator->fresh()->isKycApproved())->toBeTrue();

    $destEvent = PaymentWebhookEvent::create([
        'event_id' => 'evt_pd_01',
        'event_type' => 'payout_destination.approved',
        'payload' => [
            'account' => 'acct_wh_01',
            'data' => [
                'id' => 'pd_wh_ngn_01',
                'currency' => 'NGN',
                'country' => 'NG',
                'type' => 'bank_account',
                'status' => 'approved',
                'is_usable' => true,
                'bank_name' => 'GTBank',
            ],
        ],
        'signature_valid' => true,
        'received_at' => now(),
    ]);

    (new ProcessBachsWebhookJob($destEvent->id))->handle(app(\App\Services\PaymentFinalizer::class));
    $profile = EducatorPayoutProfile::where('gateway_destination_id', 'pd_wh_ngn_01')->firstOrFail();
    expect($profile->is_usable)->toBeTrue()->and($profile->status)->toBe('approved');
});

it('enforces withdrawal UI gates, net amount preview, and timeout recovery reconciliation by reference', function () {
    Mail::fake();
    ['user' => $user, 'creator' => $creator] = makeEducator('NG');
    Wallet::create(['creator_id' => $creator->id, 'currency' => 'NGN', 'available_amount' => '1000.00', 'pending_amount' => '0.00']);

    // Incomplete KYC shows exact required prompt
    Livewire::actingAs($user)
        ->test(CreatorWithdrawals::class)
        ->assertSee('Complete identity verification before requesting a withdrawal.');

    // Approved KYC without payout destination prompts to add one
    CreatorBachsAccount::create([
        'creator_id' => $creator->id,
        'account_id' => 'acct_wd_01',
        'country' => 'NG',
        'environment' => 'sandbox',
        'status' => 'active',
        'requirements_collector' => 'bachs',
        'verification_status' => CreatorBachsAccount::STATUS_APPROVED,
        'capabilities' => ['payouts' => 'active'],
        'verified_at' => now(),
    ]);

    Livewire::actingAs($user)
        ->test(CreatorWithdrawals::class)
        ->assertSee('Add a payout destination to withdraw');

    // Approved destination unlocks form + confirmation
    $profile = EducatorPayoutProfile::create([
        'creator_id' => $creator->id,
        'bachs_account_id' => 'acct_wd_01',
        'currency' => 'NGN',
        'country' => 'NG',
        'gateway_destination_id' => 'pd_ngn_usable',
        'destination_type' => 'bank_account',
        'status' => 'approved',
        'is_usable' => true,
    ]);

    // Simulate stuck SUBMITTING payout after API timeout (no gateway_payout_id yet)
    $stuck = Withdrawal::create([
        'creator_id' => $creator->id,
        'payout_profile_id' => $profile->id,
        'internal_reference' => 'WDR-TIMEOUT-01',
        'gateway_reference' => 'WDR-GW-TIMEOUT-01',
        'currency' => 'NGN',
        'amount' => '200.00',
        'fee' => '50.00',
        'total_debited' => '250.00',
        'status' => Withdrawal::SUBMITTING,
        'requested_at' => now()->subMinutes(20),
        'gateway_submitted_at' => now()->subMinutes(15),
    ]);

    Http::fake([
        'https://sandbox-api.bachs.io/v1/payouts*' => Http::response([
            'data' => [[
                'id' => 'po_recovered_01',
                'reference' => 'WDR-GW-TIMEOUT-01',
                'status' => 'paid',
            ]],
        ], 200),
    ]);

    (new ReconcileWithdrawalsJob())->handle(app(BachsService::class), app(WithdrawalService::class));

    $stuck->refresh();
    expect($stuck->gateway_payout_id)->toBe('po_recovered_01')
        ->and($stuck->status)->toBe(Withdrawal::SUCCESSFUL);
});

it('transfers funds to the educator connected account then triggers payout with X-Account-Id', function () {
    ['creator' => $creator] = makeEducator('US');
    $primaryAdmin = User::factory()->create([
        'role' => 'admin',
        'is_primary_admin' => true,
        'email_verified_at' => now(),
    ]);

    CreatorBachsAccount::create([
        'creator_id' => $creator->id,
        'account_id' => 'acct_us_bridge_01',
        'country' => 'US',
        'environment' => 'sandbox',
        'status' => 'active',
        'requirements_collector' => 'platform',
        'verification_status' => CreatorBachsAccount::STATUS_APPROVED,
        'capabilities' => ['payouts' => ['status' => 'active'], 'platform_transfers' => ['status' => 'active']],
        'verified_at' => now(),
    ]);

    $profile = EducatorPayoutProfile::create([
        'creator_id' => $creator->id,
        'bachs_account_id' => 'acct_us_bridge_01',
        'currency' => 'USD',
        'country' => 'US',
        'gateway_destination_id' => 'pd_us_bridge_01',
        'destination_type' => 'bank_account',
        'status' => 'approved',
        'is_usable' => true,
    ]);

    $withdrawal = Withdrawal::create([
        'creator_id' => $creator->id,
        'payout_profile_id' => $profile->id,
        'internal_reference' => 'WDR-BRIDGE-01',
        'gateway_reference' => 'WDR-GW-BRIDGE-01',
        'currency' => 'USD',
        'amount' => '150.00',
        'fee' => '1.50',
        'total_debited' => '151.50',
        'status' => Withdrawal::APPROVED,
        'requested_at' => now()->subMinutes(10),
        'approved_at' => now()->subMinutes(5),
    ]);

    Http::fake([
        'https://sandbox-api.bachs.io/v1/transfers' => Http::response([
            'id' => 'tr_bridge_01',
            'status' => 'paid',
        ], 201),
        'https://sandbox-api.bachs.io/v1/payouts' => Http::response([
            'id' => 'po_bridge_01',
            'status' => 'processing',
        ], 201),
    ]);

    app(WithdrawalService::class)->process($withdrawal, app(BachsService::class), $primaryAdmin->id);

    expect($withdrawal->fresh()->status)->toBe(Withdrawal::PROCESSING)
        ->and($withdrawal->fresh()->gateway_payout_id)->toBe('po_bridge_01');

    Http::assertSent(function (\Illuminate\Http\Client\Request $request) {
        return $request->url() === 'https://sandbox-api.bachs.io/v1/transfers'
            && ($request->data()['destination'] ?? null) === 'acct_us_bridge_01'
            && ($request->data()['amount'] ?? null) === '150.00'
            && ($request->data()['currency'] ?? null) === 'USD';
    });

    Http::assertSent(function (\Illuminate\Http\Client\Request $request) {
        return $request->url() === 'https://sandbox-api.bachs.io/v1/payouts'
            && $request->header('X-Account-Id') === ['acct_us_bridge_01']
            && ($request->data()['destination'] ?? null) === 'pd_us_bridge_01'
            && ($request->data()['amount'] ?? null) === '150.00';
    });
});

it('warns immediately when balance is empty or cannot cover payout fees and calculates max withdrawable after fees', function () {
    expect(WithdrawalService::maxWithdrawableAmount('NGN', '10000.00'))->toBe('9950.00')
        ->and(WithdrawalService::maxWithdrawableAmount('NGN', '40.00'))->toBe('0.00')
        ->and(WithdrawalService::maxWithdrawableAmount('USD', '200.00'))->toBe('198.01')
        ->and(WithdrawalService::maxWithdrawableAmount('USD', '2000.00'))->toBe('1985.00');

    ['user' => $user, 'creator' => $creator] = makeEducator('NG');
    CreatorBachsAccount::create([
        'creator_id' => $creator->id,
        'account_id' => 'acct_bal_01',
        'country' => 'NG',
        'environment' => 'sandbox',
        'status' => 'active',
        'verification_status' => CreatorBachsAccount::STATUS_APPROVED,
        'capabilities' => ['payouts' => ['status' => 'active']],
        'verified_at' => now(),
    ]);
    $profile = EducatorPayoutProfile::create([
        'creator_id' => $creator->id,
        'bachs_account_id' => 'acct_bal_01',
        'currency' => 'NGN',
        'country' => 'NG',
        'gateway_destination_id' => 'pd_bal_01',
        'destination_type' => 'bank_account',
        'status' => 'approved',
        'is_usable' => true,
    ]);

    // 0 balance warns immediately
    $wallet = Wallet::create(['creator_id' => $creator->id, 'currency' => 'NGN', 'available_amount' => '0.00', 'pending_amount' => '0.00']);
    Livewire::actingAs($user)
        ->test(CreatorWithdrawals::class)
        ->assertSee('Insufficient available balance to withdraw');

    // ₦10,000 balance typing ₦10,000 warns about ₦50 fee and offers ₦9,950 max
    $wallet->update(['available_amount' => '10000.00']);
    Livewire::actingAs($user)
        ->test(CreatorWithdrawals::class)
        ->set('payoutProfileId', $profile->id)
        ->set('amount', '10000')
        ->assertSee('Insufficient funds')
        ->assertSee('9,950.00')
        ->call('prepareConfirmation')
        ->assertHasErrors(['amount'])
        ->call('useMaxAmount')
        ->assertSet('amount', '9950.00');
});
