<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WalletLedgerEntry extends Model
{
    public $timestamps = true;

    protected $fillable = [
        'creator_id', 'currency', 'entry_type', 'amount',
        'balance_before', 'balance_after', 'source_type', 'source_id',
        'reason', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'balance_before' => 'decimal:2',
            'balance_after' => 'decimal:2',
        ];
    }
}
