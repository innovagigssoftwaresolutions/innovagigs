<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CreatorKycEmailOtp extends Model
{
    protected $table = 'creator_kyc_email_otps';

    protected $fillable = [
        'creator_id',
        'email',
        'otp_hash',
        'expires_at',
        'attempts',
        'last_sent_at',
        'used_at',
        'locked_at',
    ];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'last_sent_at' => 'datetime',
            'used_at' => 'datetime',
            'locked_at' => 'datetime',
        ];
    }

    public function creator()
    {
        return $this->belongsTo(Creators::class, 'creator_id');
    }
}
