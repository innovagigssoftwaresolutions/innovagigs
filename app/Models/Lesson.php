<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Lesson extends Model
{
    use HasFactory;

    protected $fillable = [
        'module_id',
        'title',
        'slug',
        'content',
        'content_type',
        'attachments',
        'order',
        'duration_seconds',
        'published'
    ];

    protected $casts = [
        'content' => 'array',
        'attachments' => 'array',
    ];

    // Relations
    public function module()
    {
        return $this->belongsTo(Module::class);
    }

    public function cells()
    {
        return $this->hasMany(LessonCell::class)->orderBy('sort_order');
    }

    // public function quizzes()
    // {
    //     return $this->hasMany(Quiz::class);
    // }
    public function quiz()
    {
        return $this->hasOne(Quiz::class);
    }

    /**
     * Quizzes attached to this lesson. The legacy quizzes.lesson_id relation
     * remains available for compatibility; the pivot supports reusing an
     * existing quiz without moving it away from its original lesson.
     */
    public function quizzes()
    {
        return $this->belongsToMany(Quiz::class)->withTimestamps();
    }
}
