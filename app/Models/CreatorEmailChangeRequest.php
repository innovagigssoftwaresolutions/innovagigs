<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CreatorEmailChangeRequest extends Model
{
    protected $table = 'creator_email_change_requests';

    protected $fillable = [
        'creator_id',
        'user_id',
        'old_email',
        'new_email',
        'requires_old_email_otp',
        'old_otp_hash',
        'old_otp_expires_at',
        'old_otp_attempts',
        'old_otp_verified_at',
        'new_otp_hash',
        'new_otp_expires_at',
        'new_otp_attempts',
        'new_otp_verified_at',
        'last_sent_at',
        'completed_at',
        'cancelled_at',
    ];

    protected function casts(): array
    {
        return [
            'requires_old_email_otp' => 'boolean',
            'old_otp_expires_at' => 'datetime',
            'old_otp_verified_at' => 'datetime',
            'new_otp_expires_at' => 'datetime',
            'new_otp_verified_at' => 'datetime',
            'last_sent_at' => 'datetime',
            'completed_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function isAwaitingOldOtp(): bool
    {
        return $this->requires_old_email_otp
            && $this->old_otp_verified_at === null
            && $this->completed_at === null
            && $this->cancelled_at === null;
    }

    public function isAwaitingNewOtp(): bool
    {
        return (! $this->requires_old_email_otp || $this->old_otp_verified_at !== null)
            && $this->new_otp_verified_at === null
            && $this->completed_at === null
            && $this->cancelled_at === null;
    }
}
