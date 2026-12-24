<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Withdrawal extends Model
{
    public const REQUESTED = 'requested';
    public const AWAITING_OTP = 'awaiting_otp';
    public const PENDING_REVIEW = 'pending_review';
    public const APPROVED = 'approved';
    public const SUBMITTING = 'submitting';
    public const PROCESSING = 'processing';
    public const SUCCESSFUL = 'successful';
    public const FAILED = 'failed';
    public const REJECTED = 'rejected';
    public const REVERSED = 'reversed';
    public const CANCELLED = 'cancelled';
    public const EXPIRED = 'expired';

    /** Statuses that hold reserved funds against the creator wallet. */
    public const RESERVED_STATUSES = [
        self::REQUESTED,
        self::PENDING_REVIEW,
        self::APPROVED,
        self::SUBMITTING,
        self::PROCESSING,
    ];

    /** Explicit state-machine allow-list. */
    public const ALLOWED_TRANSITIONS = [
        self::REQUESTED => [self::AWAITING_OTP, self::CANCELLED, self::EXPIRED, self::REJECTED],
        self::AWAITING_OTP => [self::PENDING_REVIEW, self::CANCELLED, self::EXPIRED, self::REJECTED],
        self::PENDING_REVIEW => [self::APPROVED, self::REJECTED],
        self::APPROVED => [self::SUBMITTING, self::REJECTED],
        self::SUBMITTING => [self::PROCESSING, self::FAILED, self::SUCCESSFUL],
        self::PROCESSING => [self::SUCCESSFUL, self::FAILED, self::REVERSED],
        self::SUCCESSFUL => [self::REVERSED],
        self::FAILED => [],
        self::REJECTED => [],
        self::REVERSED => [],
        self::CANCELLED => [],
        self::EXPIRED => [],
    ];

    protected $fillable = [
        'creator_id', 'payout_profile_id', 'internal_reference', 'gateway_payout_id',
        'gateway_transfer_id', 'gateway_clawback_transfer_id',
        'gateway_reference', 'currency', 'amount', 'fee', 'total_debited',
        'status', 'gateway_status', 'failure_reason',
        'requested_at', 'otp_verified_at', 'approved_at', 'gateway_submitted_at',
        'processing_at', 'successful_at', 'failed_at', 'cancelled_at',
        'last_reconciliation_at', 'reviewed_by',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'fee' => 'decimal:2',
            'total_debited' => 'decimal:2',
            'requested_at' => 'datetime',
            'otp_verified_at' => 'datetime',
            'approved_at' => 'datetime',
            'gateway_submitted_at' => 'datetime',
            'processing_at' => 'datetime',
            'successful_at' => 'datetime',
            'failed_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'last_reconciliation_at' => 'datetime',
        ];
    }

    public function canTransitionTo(string $targetStatus): bool
    {
        return in_array($targetStatus, self::ALLOWED_TRANSITIONS[$this->status] ?? [], true);
    }

    public function creator()
    {
        return $this->belongsTo(Creators::class, 'creator_id');
    }

    public function payoutProfile()
    {
        return $this->belongsTo(EducatorPayoutProfile::class, 'payout_profile_id');
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function otps()
    {
        return $this->hasMany(WithdrawalOtp::class, 'withdrawal_id');
    }
}
