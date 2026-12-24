<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EducatorPayoutProfile extends Model
{
    protected $table = 'educator_payout_profiles';

    protected $fillable = [
        'creator_id',
        'bachs_account_id',
        'currency',
        'country',
        'gateway_destination_id',
        'destination_type',
        'account_holder_name',
        'status',
        'status_reason',
        'is_usable',
        'destination_metadata',
        'approved_at',
        'available_for_withdrawal_at',
        'last_synced_at',
    ];

    protected function casts(): array
    {
        return [
            'is_usable' => 'boolean',
            'destination_metadata' => 'array',
            'approved_at' => 'datetime',
            'available_for_withdrawal_at' => 'datetime',
            'last_synced_at' => 'datetime',
        ];
    }

    public function creator()
    {
        return $this->belongsTo(Creators::class, 'creator_id');
    }
}
