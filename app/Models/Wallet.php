<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Wallet extends Model
{
    protected $fillable = [
        'creator_id', 'currency', 'available_amount', 'pending_amount', 'locked_at',
    ];

    protected function casts(): array
    {
        return [
            'available_amount' => 'decimal:2',
            'pending_amount' => 'decimal:2',
            'locked_at' => 'datetime',
        ];
    }

    public function creator()
    {
        return $this->belongsTo(Creators::class, 'creator_id');
    }

    public function ledgerEntries()
    {
        return $this->hasMany(WalletLedgerEntry::class, 'creator_id', 'creator_id');
    }
}
