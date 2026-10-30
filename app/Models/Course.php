<?php

namespace App\Models;

use App\Models\Creators;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Course extends Model
{
    use HasFactory;

    protected $fillable = [
        'creator_id',
        'career_id',
        'skill_id',
        'name',
        'slug',
        'description',
        'thumbnail',
        'price',
        'version',
        'parent_course_id',
        'published',
        'suspended_at',
        'suspension_reason',
        'meta'
    ];

    protected $casts = [
        'meta' => 'array',
        'suspended_at' => 'datetime',
    ];

    // Moderation helpers (safe state changes — never deletes).
    public function isSuspended(): bool
    {
        return $this->suspended_at !== null;
    }

    /** Publicly purchasable/visible: published AND not suspended. */
    public function isVisible(): bool
    {
        return (bool) $this->published && $this->suspended_at === null;
    }

    public function statusLabel(): string
    {
        if ($this->isSuspended()) {
            return 'Suspended';
        }

        return $this->published ? 'Published' : 'Draft';
    }

    public function scopeNotSuspended($query)
    {
        return $query->whereNull('suspended_at');
    }

    public function scopeVisible($query)
    {
        return $query->where('published', true)->whereNull('suspended_at');
    }

    // Relations
    public function modules()
    {
        return $this->hasMany(Module::class);
    }

    public function enrollments()
    {
        return $this->hasMany(Enrollment::class);
    }

    public function reviews()
    {
        return $this->hasMany(CourseReviews::class, 'course_id');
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
