<?php

use App\Livewire\Admin\Settings as AdminSettings;
use App\Livewire\Admin\Withdrawals\Index as AdminWithdrawalsIndex;
use App\Mail\PayoutDestinationAddedMail;
use App\Models\Course;
use App\Models\CreatorBachsAccount;
use App\Models\Creators;
use App\Models\EducatorPayoutProfile;
use App\Models\Payment;
use App\Models\User;
use App\Models\Wallet;
use App\Models\Withdrawal;
use App\Services\BachsKycService;
use App\Services\PaymentFinalizer;
use App\Services\PaymentService;
use App\Services\WithdrawalService;
use App\Support\FinancialSettings;
use Illuminate\Support\Facades\DB;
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

it('lets the primary admin configure revenue split, min/max withdrawal limits, and safety controls while blocking secondary admins', function () {
    $primaryAdmin = User::factory()->create(['role' => 'admin', 'is_primary_admin' => true, 'email_verified_at' => now()]);
    $secondaryAdmin = User::factory()->create(['role' => 'admin', 'is_primary_admin' => false, 'email_verified_at' => now()]);

    // Secondary admin is forbidden from saving
    Livewire::actingAs($secondaryAdmin)
        ->test(AdminSettings::class)
        ->set('cresciasPercentage', '10')
        ->call('saveFinancialSettings')
        ->assertForbidden();

    // Max < Min fails validation
    Livewire::actingAs($primaryAdmin)
        ->test(AdminSettings::class)
        ->set('minWithdrawalNgn', '5000')
        ->set('maxWithdrawalNgn', '1000')
        ->call('saveFinancialSettings')
        ->assertHasErrors(['maxWithdrawalNgn']);

    // Primary admin updates revenue split (15% Crescias / 85% Educator), limits, and safety holds
    Livewire::actingAs($primaryAdmin)
        ->test(AdminSettings::class)
        ->set('educatorPercentage', '85')
        ->assertSet('cresciasPercentage', '15.00')
        ->set('minWithdrawalNgn', '500')
        ->set('maxWithdrawalNgn', '50000')
        ->set('minWithdrawalUsd', '50')
        ->set('maxWithdrawalUsd', '1000')
        ->set('newEducatorHoldDays', 10)
        ->set('destinationCoolingHours', 24)
        ->set('strictBankNameMatch', true)
        ->call('saveFinancialSettings')
        ->assertHasNoErrors();

    expect(FinancialSettings::commissionPercentage())->toBe('15.0000')
        ->and(FinancialSettings::educatorSharePercentage())->toBe('85.00')
        ->and(app(PaymentService::class)->commissionPercentage())->toBe('15.0000')
        ->and(FinancialSettings::minWithdrawal('NGN'))->toBe('500.00')
        ->and(FinancialSettings::maxWithdrawal('NGN'))->toBe('50000.00')
        ->and(FinancialSettings::minWithdrawal('USD'))->toBe('50.00')
        ->and(FinancialSettings::maxWithdrawal('USD'))->toBe('1000.00')
        ->and(FinancialSettings::newEducatorHoldDays())->toBe(10)
        ->and(FinancialSettings::destinationCoolingHours())->toBe(24)
        ->and(FinancialSettings::strictBankNameMatch())->toBeTrue();

    expect(DB::table('financial_audit_logs')->where('action', 'financial_settings.updated')->exists())->toBeTrue();
});

it('enforces configurable min/max withdrawal limits and destination cooling holds server-side', function () {
    FinancialSettings::set('min_withdrawal_usd', '50.00');
    FinancialSettings::set('max_withdrawal_usd', '500.00');

    $user = User::factory()->create(['role' => 'creator', 'email_verified_at' => now()]);
    $creator = Creators::create([
        'user_id' => $user->id,
        'name' => 'Ada Obi',
        'email' => $user->email,
        'country' => 'US',
        'meta' => ['country' => 'US'],
    ]);
    CreatorBachsAccount::create([
        'creator_id' => $creator->id,
        'account_id' => 'acct_limits_01',
        'country' => 'US',
        'environment' => 'sandbox',
        'status' => 'active',
        'verification_status' => CreatorBachsAccount::STATUS_APPROVED,
        'capabilities' => ['payouts' => ['status' => 'active']],
        'verified_at' => now(),
    ]);
    Wallet::create(['creator_id' => $creator->id, 'currency' => 'USD', 'available_amount' => '2000.00', 'pending_amount' => '0.00']);

    $profile = EducatorPayoutProfile::create([
        'creator_id' => $creator->id,
        'bachs_account_id' => 'acct_limits_01',
        'currency' => 'USD',
        'country' => 'US',
        'gateway_destination_id' => 'pd_limits_01',
        'destination_type' => 'bank_account',
        'account_holder_name' => 'Ada Obi',
        'status' => 'approved',
        'is_usable' => true,
        'available_for_withdrawal_at' => now()->addHours(12),
    ]);

    $service = app(WithdrawalService::class);

    // Below minimum
    expect(fn () => $service->request($creator->id, $profile->id, 'USD', '25.00'))
        ->toThrow(RuntimeException::class, 'below the minimum');

    // Above maximum
    expect(fn () => $service->request($creator->id, $profile->id, 'USD', '600.00'))
        ->toThrow(RuntimeException::class, 'exceeds the maximum');

    // Within limits, but blocked by destination cooling period
    expect(fn () => $service->request($creator->id, $profile->id, 'USD', '100.00'))
        ->toThrow(RuntimeException::class, 'holding period');

    // Once cooling period passes, withdrawal succeeds
    $profile->update(['available_for_withdrawal_at' => now()->subMinute()]);
    $w = $service->request($creator->id, $profile->id, 'USD', '100.00');
    expect($w->status)->toBe(Withdrawal::AWAITING_OTP);
});

it('enforces strict bank account holder name matching, sets cooling hold, and emails a security alert', function () {
    FinancialSettings::set('strict_bank_name_match', '1');
    FinancialSettings::set('destination_cooling_hours', '24');

    $user = User::factory()->create(['role' => 'creator', 'email_verified_at' => now()]);
    $creator = Creators::create([
        'user_id' => $user->id,
        'name' => 'Ada Chidinma Obi',
        'email' => $user->email,
        'country' => 'NG',
        'meta' => ['country' => 'NG'],
    ]);
    CreatorBachsAccount::create([
        'creator_id' => $creator->id,
        'account_id' => 'acct_name_01',
        'country' => 'NG',
        'environment' => 'sandbox',
        'status' => 'active',
        'verification_status' => CreatorBachsAccount::STATUS_APPROVED,
        'capabilities' => ['payouts' => ['status' => 'active']],
        'verified_at' => now(),
    ]);

    // Mismatched third-party/mule bank holder name is blocked before calling Bachs
    expect(fn () => app(BachsKycService::class)->createPayoutDestination($creator, [
        'currency' => 'NGN',
        'destination_type' => 'bank_account',
        'account_name' => 'Unknown Third Party',
        'bank_name' => 'GTBank',
        'bank_code' => '058',
        'account_number' => '0123456789',
    ]))->toThrow(RuntimeException::class, 'match your registered educator name');

    // Matching name succeeds, sets 24h cooling hold, and sends security alert email
    Http::fake([
        'https://sandbox-api.bachs.io/v1/payouts/destinations' => Http::response([
            'id' => 'pd_name_ok_01',
            'currency' => 'NGN',
            'country' => 'NG',
            'type' => 'bank_account',
            'status' => 'approved',
            'is_usable' => true,
            'bank_name' => 'GTBank',
        ], 201),
    ]);

    $profile = app(BachsKycService::class)->createPayoutDestination($creator, [
        'currency' => 'NGN',
        'destination_type' => 'bank_account',
        'account_name' => 'Obi Ada',
        'bank_name' => 'GTBank',
        'bank_code' => '058',
        'account_number' => '0123456789',
    ]);

    expect($profile->account_holder_name)->toBe('Obi Ada')
        ->and($profile->available_for_withdrawal_at)->not->toBeNull()
        ->and($profile->available_for_withdrawal_at->isFuture())->toBeTrue();

    Mail::assertSent(PayoutDestinationAddedMail::class, fn ($m) => $m->hasTo($user->email));
});

it('applies rolling settlement hold to new educators and claws back failed payout transfers', function () {
    FinancialSettings::set('new_educator_hold_days', '10');

    $buyer = User::factory()->create();
    $creatorUser = User::factory()->create(['role' => 'creator', 'email_verified_at' => now()]);
    $creator = Creators::create([
        'user_id' => $creatorUser->id,
        'name' => 'New Educator',
        'email' => $creatorUser->email,
        'country' => 'NG',
        'meta' => ['country' => 'NG'],
    ]);
    $course = Course::create([
        'creator_id' => $creator->id,
        'name' => 'Hold Test Course',
        'slug' => 'hold-test-course',
        'description' => 'Test',
        'price' => 1000,
        'price_ngn' => 1000,
        'published' => true,
        'moderation_status' => Course::STATUS_PUBLISHED,
    ]);
    $payment = Payment::create([
        'user_id' => $buyer->id,
        'course_id' => $course->id,
        'creator_id' => $creator->id,
        'internal_reference' => 'CRS-HOLD-TEST',
        'status' => Payment::PENDING,
        'currency' => 'NGN',
        'gross_amount' => '1000.00',
        'commission_percentage' => '15.0000',
    ]);

    app(PaymentFinalizer::class)->finalizeSuccessful($payment, [
        'data' => [
            'charge_id' => 'ch_hold_01',
            'checkout_id' => 'chk_hold_01',
            'amount' => '1000.00',
            'currency' => 'NGN',
            'processing_fee' => '20.00',
            'processing_fee_currency' => 'NGN',
            'fee_bearer' => 'merchant',
            'settlement_amount' => '980.00',
            'settlement_currency' => 'NGN',
        ],
    ]);

    $payment->refresh();
    // New educator (< 3 successful payouts) has earnings held for 10 days even on NGN
    expect($payment->earnings_available_at->greaterThan(now()->addDays(9)))->toBeTrue()
        ->and($payment->commission_amount)->toBe('147.00')
        ->and($payment->educator_net)->toBe('833.00');

    // Clawback test on a failed withdrawal with a recorded connected-account transfer
    $primaryAdmin = User::factory()->create(['role' => 'admin', 'is_primary_admin' => true, 'email_verified_at' => now()]);
    $profile = EducatorPayoutProfile::create([
        'creator_id' => $creator->id,
        'bachs_account_id' => 'acct_claw_01',
        'currency' => 'NGN',
        'country' => 'NG',
        'gateway_destination_id' => 'pd_claw_01',
        'destination_type' => 'bank_account',
        'status' => 'approved',
        'is_usable' => true,
    ]);
    $failedWithdrawal = Withdrawal::create([
        'creator_id' => $creator->id,
        'payout_profile_id' => $profile->id,
        'internal_reference' => 'WDR-CLAW-01',
        'gateway_reference' => 'WDR-GW-CLAW-01',
        'gateway_transfer_id' => 'tr_sent_01',
        'currency' => 'NGN',
        'amount' => '500.00',
        'fee' => '50.00',
        'total_debited' => '550.00',
        'status' => Withdrawal::FAILED,
        'requested_at' => now()->subHour(),
        'failed_at' => now()->subMinutes(10),
    ]);

    Http::fake([
        'https://sandbox-api.bachs.io/v1/transfers' => Http::response([
            'id' => 'tr_clawback_01',
            'status' => 'paid',
        ], 201),
    ]);

    Livewire::actingAs($primaryAdmin)
        ->test(AdminWithdrawalsIndex::class)
        ->call('clawbackTransfer', $failedWithdrawal->id);

    expect($failedWithdrawal->fresh()->gateway_clawback_transfer_id)->toBe('tr_clawback_01');
    Http::assertSent(function (\Illuminate\Http\Client\Request $request) {
        return $request->url() === 'https://sandbox-api.bachs.io/v1/transfers'
            && $request->header('X-Account-Id') === ['acct_claw_01']
            && ($request->data()['destination'] ?? null) === 'self'
            && ($request->data()['amount'] ?? null) === '500.00';
    });
});

it('verifies account_name from Bachs webhooks and starts the 48-hour cooling hold only after name match', function () {
    $user = User::factory()->create(['role' => 'creator', 'email_verified_at' => now()]);
    $creator = Creators::create([
        'user_id' => $user->id,
        'name' => 'Chidi Okonkwo',
        'email' => $user->email,
        'country' => 'NG',
        'kyc_verified_email' => $user->email,
        'kyc_email_verified_at' => now(),
        'meta' => ['country' => 'NG'],
    ]);
    CreatorBachsAccount::create([
        'creator_id' => $creator->id,
        'account_id' => 'acct_wh_match_01',
        'country' => 'NG',
        'environment' => 'sandbox',
        'status' => 'active',
        'verification_status' => CreatorBachsAccount::STATUS_APPROVED,
        'capabilities' => ['payouts' => ['status' => 'active']],
        'verified_at' => now(),
    ]);

    // 1. Mismatched account_name returned by Bachs is held in name_mismatch_review
    $mismatched = app(BachsKycService::class)->syncPayoutDestinationFromWebhook([
        'id' => 'pd_wh_mismatch_01',
        'currency' => 'NGN',
        'country' => 'NG',
        'type' => 'bank_account',
        'status' => 'approved',
        'is_usable' => true,
        'account_name' => 'Someone Else Entirely',
        'bank_name' => 'GTBank',
    ], 'acct_wh_match_01');

    expect($mismatched->is_usable)->toBeFalse()
        ->and($mismatched->status)->toBe('name_mismatch_review')
        ->and($mismatched->available_for_withdrawal_at)->toBeNull();

    // 2. Matching account_name returned by Bachs activates with default 48-hour cooling hold
    $matched = app(BachsKycService::class)->syncPayoutDestinationFromWebhook([
        'id' => 'pd_wh_matched_01',
        'currency' => 'NGN',
        'country' => 'NG',
        'type' => 'bank_account',
        'status' => 'approved',
        'is_usable' => true,
        'account_name' => 'OKONKWO CHIDI',
        'bank_name' => 'GTBank',
    ], 'acct_wh_match_01');

    expect($matched->is_usable)->toBeTrue()
        ->and($matched->available_for_withdrawal_at)->not->toBeNull()
        ->and($matched->available_for_withdrawal_at->greaterThan(now()->addHours(47)))->toBeTrue();

    // 3. KYC page shows passed/editable badges and plain-language labels (no Bachs brand or duplicate form)
    Livewire::actingAs($user)
        ->test(\App\Livewire\Creator\Kyc::class)
        ->assertSee('PASSED')
        ->assertSee('SECURITY HOLD')
        ->assertSee('NAME CHECK NEEDED')
        ->assertSee('Manage or add bank account')
        ->assertDontSee('Bachs')
        ->assertDontSee('Register payout destination with Bachs');
});
