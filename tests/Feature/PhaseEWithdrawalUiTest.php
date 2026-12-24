<?php

use App\Livewire\Admin\Withdrawals\Index as AdminWithdrawalsIndex;
use App\Livewire\Creator\Withdrawals as CreatorWithdrawals;
use App\Mail\WithdrawalOtpMail;
use App\Models\Creators;
use App\Models\EducatorKycSubmission;
use App\Models\EducatorPayoutProfile;
use App\Models\User;
use App\Models\Wallet;
use App\Models\WalletLedgerEntry;
use App\Models\Withdrawal;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;

function phaseESetup(string $country = 'US', string $currency = 'USD', string $balance = '500.00'): array
{
    Mail::fake();

    $user = User::factory()->create(['role' => 'creator', 'email_verified_at' => now()]);
    $creator = Creators::create([
        'user_id' => $user->id,
        'name' => 'Phase E Educator',
        'email' => $user->email,
        'meta' => ['country' => $country],
    ]);
    RateLimiter::clear('withdrawal-otp:creator:'.$creator->id);

    EducatorKycSubmission::create([
        'creator_id' => $creator->id,
        'status' => 'approved',
        'legal_name' => 'Phase E Educator',
        'country' => $country,
        'id_type' => 'passport',
        'id_document_number' => 'P12345',
        'id_document_path' => 'kyc-documents/test.pdf',
        'submitted_at' => now()->subDay(),
        'reviewed_at' => now()->subHour(),
    ]);

    $profile = EducatorPayoutProfile::create([
        'creator_id' => $creator->id,
        'currency' => $currency,
        'gateway_destination_id' => 'pd_phase_e_'.uniqid(),
        'destination_type' => 'wire',
        'status' => 'approved',
        'is_usable' => true,
        'destination_metadata' => ['label' => 'Primary '.$currency],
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

    $secondaryAdmin = User::factory()->create([
        'role' => 'admin',
        'is_primary_admin' => false,
        'email_verified_at' => now(),
    ]);

    return compact('user', 'creator', 'profile', 'wallet', 'primaryAdmin', 'secondaryAdmin');
}

it('runs the full sandbox withdrawal lifecycle through educator and primary-admin UIs', function () {
    config(['bachs.api_key' => 'sk_sandbox_phase_e', 'bachs.env' => 'sandbox', 'bachs.base_url' => 'https://sandbox-api.bachs.io']);
    Http::fake([
        'https://sandbox-api.bachs.io/v1/payouts' => Http::response(['payout_id' => 'po_ui_1', 'status' => 'processing'], 201),
    ]);

    ['user' => $user, 'creator' => $creator, 'profile' => $profile, 'wallet' => $wallet, 'primaryAdmin' => $primaryAdmin, 'secondaryAdmin' => $secondaryAdmin] = phaseESetup('US', 'USD', '500.00');

    // Step 1: Educator requests USD withdrawal (150.50 -> fee rounds half-up to 1.51, total 152.01)
    $this->actingAs($user)->get(route('creator.withdrawals'))->assertOk();

    $sentOtp = null;
    Livewire::actingAs($user)
        ->test(CreatorWithdrawals::class)
        ->set('currency', 'USD')
        ->set('payoutProfileId', $profile->id)
        ->set('amount', '150.50')
        ->call('requestWithdrawal')
        ->assertHasNoErrors();

    Mail::assertSent(WithdrawalOtpMail::class, function ($mail) use (&$sentOtp, $user) {
        $sentOtp = $mail->details['Verification code'];
        return $mail->hasTo($user->email);
    });

    $withdrawal = Withdrawal::where('creator_id', $creator->id)->firstOrFail();
    expect($withdrawal->status)->toBe(Withdrawal::AWAITING_OTP)
        ->and((string) $withdrawal->fee)->toBe('1.51')
        ->and((string) $withdrawal->total_debited)->toBe('152.01')
        ->and((string) $wallet->fresh()->available_amount)->toBe('500.00');

    // Step 2: Educator verifies OTP -> funds reserved, sent for review
    Livewire::actingAs($user)
        ->test(CreatorWithdrawals::class)
        ->set("otpCodes.{$withdrawal->id}", $sentOtp)
        ->call('verifyOtp', $withdrawal->id)
        ->assertHasNoErrors();

    expect($withdrawal->fresh()->status)->toBe(Withdrawal::PENDING_REVIEW)
        ->and((string) $wallet->fresh()->available_amount)->toBe('347.99')
        ->and(WalletLedgerEntry::where('entry_type', 'withdrawal_reserve')->count())->toBe(1);

    // Step 3: Secondary admin is blocked (403)
    $this->actingAs($secondaryAdmin)->get(route('admin.withdrawals.index'))->assertForbidden();

    // Step 4: Primary admin approves and processes via Bachs sandbox fake
    $this->actingAs($primaryAdmin)->get(route('admin.withdrawals.index'))->assertOk();

    Livewire::actingAs($primaryAdmin)
        ->test(AdminWithdrawalsIndex::class)
        ->call('approve', $withdrawal->id)
        ->call('processPayout', $withdrawal->id);

    $withdrawal->refresh();
    expect($withdrawal->status)->toBe(Withdrawal::PROCESSING)
        ->and($withdrawal->gateway_payout_id)->toBe('po_ui_1')
        ->and(DB::table('financial_audit_logs')->where('subject_id', $withdrawal->id)->where('action', 'withdrawal.approved')->exists())->toBeTrue()
        ->and(DB::table('financial_audit_logs')->where('subject_id', $withdrawal->id)->where('action', 'withdrawal.processing')->exists())->toBeTrue();
});

it('lets an educator cancel an unverified withdrawal and keeps wallet untouched', function () {
    ['user' => $user, 'creator' => $creator, 'profile' => $profile, 'wallet' => $wallet] = phaseESetup('NG', 'NGN', '1000.00');

    Livewire::actingAs($user)
        ->test(CreatorWithdrawals::class)
        ->set('currency', 'NGN')
        ->set('payoutProfileId', $profile->id)
        ->set('amount', '200.00')
        ->call('requestWithdrawal')
        ->assertHasNoErrors();

    $withdrawal = Withdrawal::where('creator_id', $creator->id)->firstOrFail();

    Livewire::actingAs($user)
        ->test(CreatorWithdrawals::class)
        ->call('cancelWithdrawal', $withdrawal->id)
        ->assertHasNoErrors();

    expect($withdrawal->fresh()->status)->toBe(Withdrawal::CANCELLED)
        ->and((string) $wallet->fresh()->available_amount)->toBe('1000.00')
        ->and(WalletLedgerEntry::count())->toBe(0);
});
