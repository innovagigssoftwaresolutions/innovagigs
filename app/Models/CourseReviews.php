<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CourseReviews extends Model
{
    protected $table = 'course_reviews';

    protected $fillable = [
        'course_id',
        'user_id',
        'rating',
        'review',
        'hidden_at',
        'hidden_reason',
    ];

    protected $casts = [
        'rating' => 'integer',
        'hidden_at' => 'datetime',
    ];

    public function isHidden(): bool
    {
        return $this->hidden_at !== null;
    }

    public function scopeVisible($query)
    {
        return $query->whereNull('hidden_at');
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
