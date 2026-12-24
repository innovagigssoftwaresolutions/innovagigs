<?php

use App\Jobs\ProcessBachsWebhookJob;
use App\Jobs\ReconcileWithdrawalsJob;
use App\Models\Course;
use App\Models\Creators;
use App\Models\EducatorKycSubmission;
use App\Models\EducatorPayoutProfile;
use App\Models\Enrollment;
use App\Models\Payment;
use App\Models\PaymentWebhookEvent;
use App\Models\User;
use App\Models\Wallet;
use App\Models\WalletLedgerEntry;
use App\Models\Withdrawal;
use App\Services\BachsService;
use App\Services\PaymentFinalizer;
use App\Services\WithdrawalService;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

function phaseCWithdrawal(string $status = Withdrawal::PROCESSING, ?string $payoutId = 'po_phase_c'): array
{
    $user = User::factory()->create(['role' => 'creator', 'email_verified_at' => now()]);
    $creator = Creators::create([
        'user_id' => $user->id,
        'name' => 'Phase C Educator',
        'email' => $user->email,
        'meta' => ['country' => 'NG'],
    ]);
    EducatorKycSubmission::create([
        'creator_id' => $creator->id,
        'status' => 'approved',
        'legal_name' => 'Phase C Educator',
        'country' => 'NG',
        'id_document_path' => 'private/kyc',
        'submitted_at' => now()->subDay(),
        'reviewed_at' => now()->subHour(),
    ]);
    $profile = EducatorPayoutProfile::create([
        'creator_id' => $creator->id,
        'currency' => 'NGN',
        'gateway_destination_id' => 'pd_'.uniqid(),
        'destination_type' => 'bank_account',
        'status' => 'approved',
        'is_usable' => true,
    ]);
    $wallet = Wallet::create([
        'creator_id' => $creator->id,
        'currency' => 'NGN',
        'available_amount' => '850.00',
        'pending_amount' => '0.00',
    ]);
    $withdrawal = Withdrawal::create([
        'creator_id' => $creator->id,
        'payout_profile_id' => $profile->id,
        'internal_reference' => 'WDR-INT-'.uniqid(),
        'gateway_reference' => 'WDR-GW-'.uniqid(),
        'gateway_payout_id' => $payoutId,
        'currency' => 'NGN',
        'amount' => '100.00',
        'fee' => '50.00',
        'total_debited' => '150.00',
        'status' => $status,
        'requested_at' => now()->subHour(),
        'otp_verified_at' => now()->subMinutes(50),
        'approved_at' => now()->subMinutes(40),
        'processing_at' => $status === Withdrawal::PROCESSING ? now()->subMinutes(30) : null,
        'successful_at' => $status === Withdrawal::SUCCESSFUL ? now()->subMinutes(10) : null,
    ]);
    WalletLedgerEntry::create([
        'creator_id' => $creator->id,
        'currency' => 'NGN',
        'entry_type' => 'withdrawal_reserve',
        'amount' => '150.00',
        'balance_before' => '1000.00',
        'balance_after' => '850.00',
        'source_type' => Withdrawal::class,
        'source_id' => $withdrawal->id,
        'reason' => 'Reserved',
    ]);

    return compact('creator', 'profile', 'wallet', 'withdrawal');
}

it('routes payout.paid webhook to mark the withdrawal successful idempotently', function () {
    ['withdrawal' => $withdrawal, 'wallet' => $wallet] = phaseCWithdrawal(Withdrawal::PROCESSING, 'po_paid_1');

    $event = PaymentWebhookEvent::create([
        'event_id' => 'evt_payout_paid_1',
        'event_type' => 'payout.paid',
        'payload' => ['id' => 'evt_payout_paid_1', 'type' => 'payout.paid', 'data' => ['object' => ['id' => 'po_paid_1', 'status' => 'paid']]],
        'signature_valid' => true,
        'received_at' => now(),
    ]);

    $job = new ProcessBachsWebhookJob($event->id);
    $job->handle(app(PaymentFinalizer::class), app(WithdrawalService::class));
    $job->handle(app(PaymentFinalizer::class), app(WithdrawalService::class));

    expect($withdrawal->fresh()->status)->toBe(Withdrawal::SUCCESSFUL)
        ->and($withdrawal->fresh()->gateway_status)->toBe('paid')
        ->and($event->fresh()->processed_at)->not->toBeNull()
        ->and((string) $wallet->fresh()->available_amount)->toBe('850.00');
});

it('routes payout.failed webhook to fail the withdrawal and restore reserved funds once', function () {
    ['withdrawal' => $withdrawal, 'wallet' => $wallet] = phaseCWithdrawal(Withdrawal::PROCESSING, 'po_fail_1');

    $event = PaymentWebhookEvent::create([
        'event_id' => 'evt_payout_fail_1',
        'event_type' => 'payout.failed',
        'payload' => ['id' => 'evt_payout_fail_1', 'type' => 'payout.failed', 'data' => ['object' => ['id' => 'po_fail_1', 'status' => 'failed', 'failure_reason' => 'Invalid account']]],
        'signature_valid' => true,
        'received_at' => now(),
    ]);

    (new ProcessBachsWebhookJob($event->id))->handle(app(PaymentFinalizer::class), app(WithdrawalService::class));

    expect($withdrawal->fresh()->status)->toBe(Withdrawal::FAILED)
        ->and($withdrawal->fresh()->failure_reason)->toBe('Invalid account')
        ->and((string) $wallet->fresh()->available_amount)->toBe('1000.00')
        ->and(WalletLedgerEntry::where('entry_type', 'withdrawal_restore')->count())->toBe(1)
        ->and($event->fresh()->processed_at)->not->toBeNull();
});

it('matches SUBMITTING withdrawal by gateway_reference and handles returned/reversed payouts after payment', function () {
    ['withdrawal' => $withdrawal, 'wallet' => $wallet] = phaseCWithdrawal(Withdrawal::SUBMITTING, null);

    $paidEvent = PaymentWebhookEvent::create([
        'event_id' => 'evt_payout_ref_paid',
        'event_type' => 'payout.paid',
        'payload' => ['id' => 'evt_payout_ref_paid', 'type' => 'payout.paid', 'data' => ['object' => ['id' => 'po_bound_1', 'reference' => $withdrawal->gateway_reference, 'status' => 'paid']]],
        'signature_valid' => true,
        'received_at' => now(),
    ]);
    (new ProcessBachsWebhookJob($paidEvent->id))->handle(app(PaymentFinalizer::class), app(WithdrawalService::class));

    expect($withdrawal->fresh()->gateway_payout_id)->toBe('po_bound_1')
        ->and($withdrawal->fresh()->status)->toBe(Withdrawal::SUCCESSFUL);

    $revEvent = PaymentWebhookEvent::create([
        'event_id' => 'evt_payout_returned_1',
        'event_type' => 'payout.returned',
        'payload' => ['id' => 'evt_payout_returned_1', 'type' => 'payout.returned', 'data' => ['object' => ['id' => 'po_bound_1', 'status' => 'returned', 'reason' => 'Account closed']]],
        'signature_valid' => true,
        'received_at' => now(),
    ]);
    (new ProcessBachsWebhookJob($revEvent->id))->handle(app(PaymentFinalizer::class), app(WithdrawalService::class));

    expect($withdrawal->fresh()->status)->toBe(Withdrawal::REVERSED)
        ->and((string) $wallet->fresh()->available_amount)->toBe('1000.00')
        ->and(WalletLedgerEntry::where('entry_type', 'withdrawal_reversal')->count())->toBe(1);
});

it('reconciles processing payouts, expires stale OTP requests, and logs gateway errors', function () {
    config(['bachs.api_key' => 'sk_sandbox_test', 'bachs.env' => 'sandbox', 'bachs.base_url' => 'https://sandbox-api.bachs.io']);
    Log::spy();

    ['withdrawal' => $paid] = phaseCWithdrawal(Withdrawal::PROCESSING, 'po_poll_paid');
    ['withdrawal' => $errored] = phaseCWithdrawal(Withdrawal::PROCESSING, 'po_poll_err');
    $stale = Withdrawal::create([
        'creator_id' => $paid->creator_id,
        'payout_profile_id' => $paid->payout_profile_id,
        'internal_reference' => 'WDR-STALE-'.uniqid(),
        'gateway_reference' => 'WDRG-STALE-'.uniqid(),
        'currency' => 'NGN',
        'amount' => '100.00',
        'fee' => '50.00',
        'total_debited' => '150.00',
        'status' => Withdrawal::AWAITING_OTP,
        'requested_at' => now()->subMinutes(45),
    ]);

    Http::fake([
        'https://sandbox-api.bachs.io/v1/payouts/po_poll_paid' => Http::response(['id' => 'po_poll_paid', 'status' => 'paid'], 200),
        'https://sandbox-api.bachs.io/v1/payouts/po_poll_err' => Http::response(['message' => 'gateway down'], 500),
    ]);

    (new ReconcileWithdrawalsJob())->handle(app(BachsService::class), app(WithdrawalService::class));

    expect($paid->fresh()->status)->toBe(Withdrawal::SUCCESSFUL)
        ->and($errored->fresh()->status)->toBe(Withdrawal::PROCESSING)
        ->and($stale->fresh()->status)->toBe(Withdrawal::EXPIRED);

    Log::shouldHaveReceived('warning')->atLeast()->once();
});

it('holds cross-currency settlements for manual verification instead of crediting the wrong wallet', function () {
    $learner = User::factory()->create(['role' => 'user']);
    $creatorUser = User::factory()->create(['role' => 'creator']);
    $creator = Creators::create([
        'user_id' => $creatorUser->id,
        'name' => 'International Creator',
        'email' => $creatorUser->email,
        'meta' => ['country' => 'US'],
    ]);
    $course = Course::create([
        'creator_id' => $creator->id,
        'name' => 'USD Course',
        'slug' => 'usd-course-guard',
        'description' => 'Test',
        'price' => 10,
        'price_usd' => 10,
        'published' => true,
        'moderation_status' => Course::STATUS_PUBLISHED,
    ]);
    $payment = Payment::create([
        'user_id' => $learner->id,
        'course_id' => $course->id,
        'creator_id' => $creator->id,
        'internal_reference' => 'CRS-CROSS-CURR',
        'status' => Payment::PENDING,
        'currency' => 'USD',
        'gross_amount' => '10.00',
        'commission_percentage' => '20.0000',
        'commission_amount' => '0.00',
        'educator_net' => '0.00',
    ]);

    app(PaymentFinalizer::class)->finalizeSuccessful($payment, [
        'data' => [
            'checkout_id' => 'chk_cross',
            'charge_id' => 'ch_cross',
            'amount' => '10.00',
            'currency' => 'USD',
            'processing_fee' => '0.50',
            'processing_fee_currency' => 'USD',
            'fee_bearer' => 'merchant',
            'settlement_amount' => '15000.00',
            'settlement_currency' => 'NGN',
        ],
    ]);

    $payment->refresh();
    expect($payment->status)->toBe(Payment::REQUIRES_VERIFICATION)
        ->and($payment->settlement_currency)->toBe('NGN')
        ->and($payment->failure_reason)->toContain('held for manual verification')
        ->and(Wallet::where('creator_id', $creator->id)->count())->toBe(0)
        ->and(Enrollment::where('user_id', $learner->id)->where('course_id', $course->id)->exists())->toBeFalse();
});
