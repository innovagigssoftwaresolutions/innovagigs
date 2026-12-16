<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Withdrawal extends Model
{
    public const REQUESTED = 'requested';
    public const AWAITING_OTP = 'awaiting_otp';
    public const PENDING_REVIEW = 'pending_review';
    public const APPROVED = 'approved';
    public const PROCESSING = 'processing';
    public const SUCCESSFUL = 'successful';
    public const FAILED = 'failed';
    public const REJECTED = 'rejected';
    public const REVERSED = 'reversed';

    protected $fillable = [
        'creator_id', 'payout_profile_id', 'internal_reference', 'gateway_payout_id',
        'gateway_reference', 'currency', 'amount', 'fee', 'total_debited',
        'status', 'failure_reason', 'requested_at', 'approved_at', 'processing_at',
        'successful_at', 'failed_at', 'last_reconciliation_at', 'reviewed_by',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'fee' => 'decimal:2',
            'total_debited' => 'decimal:2',
            'requested_at' => 'datetime',
            'approved_at' => 'datetime',
            'processing_at' => 'datetime',
            'successful_at' => 'datetime',
            'failed_at' => 'datetime',
            'last_reconciliation_at' => 'datetime',
        ];
    }
}
