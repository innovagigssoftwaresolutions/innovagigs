<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class creators extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'name',
        'email',
        'phone',
        'bio',
        'balance',
        'avatar',
        'meta',
    ];

    protected $casts = [
        'meta' => 'array',
    ];

    public function courses()
    {
        return $this->hasMany(Course::class, 'creator_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function bachsAccount()
    {
        return $this->hasOne(CreatorBachsAccount::class, 'creator_id');
    }

    public function countryCode(): string
    {
        $meta = is_array($this->meta) ? $this->meta : [];
        $country = strtoupper(trim((string) ($meta['country'] ?? 'NG')));

        return preg_match('/^[A-Z]{2}$/', $country) === 1 ? $country : 'NG';
    }

    public function isNigerian(): bool
    {
        return $this->countryCode() === 'NG';
    }

    /**
     * Display name resolves through the linked user account,
     * falling back to the stored name column for legacy rows.
     *
     * NOTE: never queries the database here — this accessor can run
     * inside loops (course cards, review lists). Callers that need the
     * live user name should eager-load `user` instead.
     */
    public function getNameAttribute(): string
    {
        if ($this->relationLoaded('user') && $this->user) {
            return $this->user->name;
        }

        if (! empty($this->attributes['name'])) {
            return $this->attributes['name'];
        }

        $meta = is_array($this->meta) ? $this->meta : [];

        return $meta['name'] ?? 'Instructor';
    }
}
