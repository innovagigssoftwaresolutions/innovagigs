<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CreatorBachsAccount extends Model
{
    public const STATUS_NOT_STARTED = 'not_started';
    public const STATUS_ACTION_REQUIRED = 'action_required';
    public const STATUS_WAITING_FOR_YOU = 'waiting_for_you';
    public const STATUS_IN_REVIEW = 'in_review';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_DECLINED = 'declined';
    public const STATUS_EXPIRED = 'expired';

    protected $table = 'creator_bachs_accounts';

    protected $fillable = [
        'creator_id',
        'account_id',
        'country',
        'environment',
        'status',
        'requirements_collector',
        'verification_status',
        'person_id',
        'capabilities',
        'requirements_currently_due',
        'requirements_past_due',
        'requirements_pending_verification',
        'requirements_disabled_reason',
        'onboarding_url',
        'onboarding_url_expires_at',
        'last_synced_at',
        'verified_at',
    ];

    protected function casts(): array
    {
        return [
            'capabilities' => 'array',
            'requirements_currently_due' => 'array',
            'requirements_past_due' => 'array',
            'requirements_pending_verification' => 'array',
            'onboarding_url_expires_at' => 'datetime',
            'last_synced_at' => 'datetime',
            'verified_at' => 'datetime',
        ];
    }

    public function creator()
    {
        return $this->belongsTo(Creators::class, 'creator_id');
    }

    public function isApproved(): bool
    {
        return $this->verification_status === self::STATUS_APPROVED;
    }

    public function hasActivePayoutCapability(): bool
    {
        $caps = is_array($this->capabilities) ? $this->capabilities : [];
        $payouts = $caps['payouts'] ?? null;

        if (is_string($payouts)) {
            return in_array(strtolower($payouts), ['active', 'enabled'], true);
        }

        if (is_array($payouts)) {
            $status = strtolower((string) ($payouts['status'] ?? ''));

            return in_array($status, ['active', 'enabled'], true);
        }

        // If capabilities wasn't returned separately, fall back to approved verification status
        return $this->isApproved() && empty($caps);
    }

    public function hasValidOnboardingLink(): bool
    {
        if (! $this->onboarding_url) {
            return false;
        }

        return $this->onboarding_url_expires_at === null
            || $this->onboarding_url_expires_at->isFuture();
    }

    public function statusLabel(): string
    {
        return match ($this->verification_status) {
            self::STATUS_ACTION_REQUIRED => 'Action required',
            self::STATUS_WAITING_FOR_YOU => 'Waiting for you',
            self::STATUS_IN_REVIEW => 'In review',
            self::STATUS_APPROVED => 'Approved',
            self::STATUS_DECLINED => 'Declined',
            self::STATUS_EXPIRED => 'Expired',
            default => 'Not started',
        };
    }
}
