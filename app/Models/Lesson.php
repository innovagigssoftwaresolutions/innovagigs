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

    // public function quizzes()
    // {
    //     return $this->hasMany(Quiz::class);
    // }
    public function quiz()
    {
        return $this->hasOne(Quiz::class);
    }
}
