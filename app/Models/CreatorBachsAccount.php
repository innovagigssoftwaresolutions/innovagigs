<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CreatorBachsAccount extends Model
{
    protected $table = 'creator_bachs_accounts';

    protected $fillable = [
        'creator_id', 'account_id', 'environment', 'status', 'capabilities',
    ];

    protected function casts(): array
    {
        return ['capabilities' => 'array'];
    }

    public function creator()
    {
        return $this->belongsTo(Creators::class, 'creator_id');
    }
}
