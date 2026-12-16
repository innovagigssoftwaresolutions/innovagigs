<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    public const INITIATED = 'initiated';
    public const PENDING = 'pending';
    public const PROCESSING = 'processing';
    public const SUCCESSFUL = 'successful';
    public const FAILED = 'failed';
    public const CANCELLED = 'cancelled';
    public const EXPIRED = 'expired';
    public const REQUIRES_VERIFICATION = 'requires_verification';
    public const REFUNDED = 'refunded';

    protected $fillable = [
        'user_id', 'course_id', 'creator_id', 'internal_reference',
        'gateway_checkout_id', 'gateway_charge_id', 'gateway_transaction_reference',
        'status', 'currency', 'gross_amount', 'processing_fee', 'processing_fee_currency',
        'commission_percentage', 'commission_amount', 'educator_net',
        'actual_collected_amount', 'gateway_payload', 'failure_reason',
        'expires_at', 'verified_at', 'succeeded_at', 'refunded_at',
        'last_reconciliation_at',
    ];

    protected function casts(): array
    {
        return [
            'gateway_payload' => 'array',
            'gross_amount' => 'decimal:2',
            'processing_fee' => 'decimal:2',
            'commission_percentage' => 'decimal:4',
            'commission_amount' => 'decimal:2',
            'educator_net' => 'decimal:2',
            'actual_collected_amount' => 'decimal:2',
            'expires_at' => 'datetime',
            'verified_at' => 'datetime',
            'succeeded_at' => 'datetime',
            'refunded_at' => 'datetime',
            'last_reconciliation_at' => 'datetime',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function course()
    {
        return $this->belongsTo(Course::class);
    }

    public function creator()
    {
        return $this->belongsTo(Creators::class, 'creator_id');
    }

    public function enrollment()
    {
        return $this->hasOne(Enrollment::class);
    }

    public function isSuccessful(): bool
    {
        return $this->status === self::SUCCESSFUL;
    }

    public function isUncertain(): bool
    {
        return in_array($this->status, [
            self::INITIATED,
            self::PENDING,
            self::PROCESSING,
            self::REQUIRES_VERIFICATION,
        ], true);
    }
}
