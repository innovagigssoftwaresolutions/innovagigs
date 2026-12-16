<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EducatorPayoutProfile extends Model
{
    protected $table = 'educator_payout_profiles';

    protected $fillable = [
        'creator_id', 'currency', 'gateway_destination_id', 'destination_type',
        'status', 'is_usable', 'destination_metadata', 'approved_at',
    ];

    protected function casts(): array
    {
        return [
            'is_usable' => 'boolean',
            'destination_metadata' => 'array',
            'approved_at' => 'datetime',
        ];
    }
}
