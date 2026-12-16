<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Enrollment extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id', 'course_id', 'payment_id', 'purchased_at', 'expires_at', 'price_paid', 'active', 'unenrolled_at', 'progress_percent'
    ];

    protected $casts = [
        'purchased_at' => 'datetime',
        'expires_at' => 'datetime',
        'unenrolled_at' => 'datetime',
        'active' => 'boolean',
        'progress_percent' => 'integer',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function course()
    {
        return $this->belongsTo(Course::class);
    }

    public function payment()
    {
        return $this->belongsTo(Payment::class);
    }

    public function paidAmountLabel(): string
    {
        $currency = strtoupper((string) ($this->payment?->currency ?? 'NGN'));
        $symbol = match ($currency) {
            'NGN' => '₦',
            'USD' => '$',
            default => $currency.' ',
        };

        return $symbol.number_format((float) $this->price_paid, 2);
    }
}
