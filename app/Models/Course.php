<?php

namespace App\Models;

use App\Models\Creators;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Course extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'description',
        'price',
        'version',
        'parent_course_id',
        'published',
        'meta'
    ];

    protected $casts = [
        'meta' => 'array',
    ];

    // Relations
    public function modules()
    {
        return $this->hasMany(Module::class);
    }

    public function enrollments()
    {
        return $this->hasMany(Enrollment::class);
    }

    public function parentCourse()
    {
        return $this->belongsTo(Course::class, 'parent_course_id');
    }

    public function childCourses()
    {
        return $this->hasMany(Course::class, 'parent_course_id');
    }

    public function lessons()
    {
        return $this->hasManyThrough(Lesson::class, Module::class);
    }
    public function creator()
    {
        return $this->belongsTo(Creators::class, 'creator_id')->withDefault([
            'name' => 'Guest Instructor',
            'avatar' => null
        ]);
    }
}
