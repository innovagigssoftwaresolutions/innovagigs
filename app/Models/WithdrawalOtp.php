<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WithdrawalOtp extends Model
{
    protected $table = 'withdrawal_otps';

    protected $fillable = [
        'withdrawal_id', 'otp_hash', 'expires_at', 'attempts', 'last_sent_at', 'used_at', 'locked_at',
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

    public function withdrawal()
    {
        return $this->belongsTo(Withdrawal::class, 'withdrawal_id');
    }
}
