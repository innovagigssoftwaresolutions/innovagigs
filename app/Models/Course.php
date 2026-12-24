<?php

namespace App\Models;

use App\Models\Creators;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Course extends Model
{
    use HasFactory;

    // Course moderation lifecycle. `published` remains the public visibility
    // flag (legacy compatibility); moderation_status records the review state.
    public const STATUS_DRAFT = 'draft';
    public const STATUS_PENDING_REVIEW = 'pending_review';
    public const STATUS_CHANGES_REQUESTED = 'changes_requested';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_PUBLISHED = 'published';
    public const STATUS_UNPUBLISHED_CHANGES = 'unpublished_changes';

    public const MODERATION_STATUSES = [
        self::STATUS_DRAFT,
        self::STATUS_PENDING_REVIEW,
        self::STATUS_CHANGES_REQUESTED,
        self::STATUS_REJECTED,
        self::STATUS_PUBLISHED,
        self::STATUS_UNPUBLISHED_CHANGES,
    ];

    protected $fillable = [
        'creator_id',
        'career_id',
        'skill_id',
        'name',
        'slug',
        'description',
        'thumbnail',
        'price',
        'price_ngn',
        'price_usd',
        'version',
        'parent_course_id',
        'published',
        'free_preview_lessons',
        'moderation_status',
        'submitted_at',
        'approved_at',
        'reviewed_at',
        'reviewed_by',
        'moderation_note',
        'rejection_reason',
        'content_hash',
        'suspended_at',
        'suspension_reason',
        'meta'
    ];

    protected $casts = [
        'meta' => 'array',
        'published' => 'boolean',
        'free_preview_lessons' => 'integer',
        'price' => 'decimal:2',
        'price_ngn' => 'decimal:2',
        'price_usd' => 'decimal:2',
        'submitted_at' => 'datetime',
        'approved_at' => 'datetime',
        'reviewed_at' => 'datetime',
        'suspended_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        // Backward compatibility for direct/legacy creation (seeders, imports,
        // internal tools): a course explicitly created as published is
        // treated as already approved. Normal creator flow always creates
        // drafts with published=false and submits through the moderation
        // service — it cannot reach the public flag directly.
        static::creating(function (Course $course) {
            if (empty($course->moderation_status)) {
                $course->moderation_status = $course->published
                    ? self::STATUS_PUBLISHED
                    : self::STATUS_DRAFT;
            }

            if ($course->moderation_status === self::STATUS_PUBLISHED && $course->published) {
                $course->approved_at ??= now();
            }
        });
    }

    // Moderation helpers (safe state changes — never deletes).
    public function isSuspended(): bool
    {
        return $this->suspended_at !== null;
    }

    /** Publicly purchasable/visible: approved, published AND not suspended. */
    public function isVisible(): bool
    {
        return (bool) $this->published
            && $this->moderation_status === self::STATUS_PUBLISHED
            && $this->suspended_at === null;
    }

    public function isPendingReview(): bool
    {
        return $this->moderation_status === self::STATUS_PENDING_REVIEW;
    }

    public function isApproved(): bool
    {
        return $this->moderation_status === self::STATUS_PUBLISHED;
    }

    /**
     * Number of first published lessons publicly previewable (0–3).
     * Backward-compatible default of 3 when unset on legacy rows.
     */
    public function freePreviewLessonsCount(): int
    {
        if ($this->free_preview_lessons === null) {
            return \App\Support\CoursePreview::DEFAULT_FREE_LESSONS;
        }

        return max(
            \App\Support\CoursePreview::MIN_FREE_LESSONS,
            min(\App\Support\CoursePreview::MAX_FREE_LESSONS, (int) $this->free_preview_lessons)
        );
    }

    public function publicPriceCurrency(): string
    {
        return $this->creator->isNigerian() ? 'NGN' : 'USD';
    }

    public function priceForCurrency(string $currency): ?string
    {
        $currency = strtoupper($currency);

        if ($currency === 'NGN') {
            if (! $this->creator->isNigerian()) {
                return null;
            }

            return $this->price_ngn !== null ? (string) $this->price_ngn : ($this->price !== null ? (string) $this->price : null);
        }

        return $currency === 'USD' && $this->price_usd !== null
            ? (string) $this->price_usd
            : null;
    }

    public function needsResubmission(): bool
    {
        return in_array($this->moderation_status, [
            self::STATUS_DRAFT,
            self::STATUS_CHANGES_REQUESTED,
            self::STATUS_REJECTED,
            self::STATUS_UNPUBLISHED_CHANGES,
        ], true);
    }

    public function statusLabel(): string
    {
        if ($this->isSuspended()) {
            return 'Suspended';
        }

        return match ($this->moderation_status) {
            self::STATUS_PENDING_REVIEW => 'Pending review',
            self::STATUS_CHANGES_REQUESTED => 'Changes requested',
            self::STATUS_REJECTED => 'Rejected',
            self::STATUS_PUBLISHED => 'Published',
            self::STATUS_UNPUBLISHED_CHANGES => 'Updates pending review',
            default => 'Draft',
        };
    }

    /** UI tone token used by the existing Crescias badge styles. */
    public function statusTone(): string
    {
        if ($this->isSuspended()) {
            return 'danger';
        }

        return match ($this->moderation_status) {
            self::STATUS_PENDING_REVIEW => 'warning',
            self::STATUS_CHANGES_REQUESTED => 'warning',
            self::STATUS_REJECTED => 'danger',
            self::STATUS_PUBLISHED => 'success',
            self::STATUS_UNPUBLISHED_CHANGES => 'warning',
            default => 'neutral',
        };
    }

    public function scopeNotSuspended($query)
    {
        return $query->whereNull('suspended_at');
    }

    public function scopeVisible($query)
    {
        return $query
            ->where('published', true)
            ->where('moderation_status', self::STATUS_PUBLISHED)
            ->whereNull('suspended_at');
    }

    public function scopePendingReview($query)
    {
        return $query->where('moderation_status', self::STATUS_PENDING_REVIEW);
    }

    public function scopeAwaitingModeration($query)
    {
        return $query->where('moderation_status', self::STATUS_PENDING_REVIEW);
    }

    /**
     * Deterministic fingerprint of the content an administrator reviewed.
     * Used for auditing and to make later substantial edits detectable.
     */
    public function computeContentHash(): string
    {
        $modules = $this->modules()
            ->with(['lessons.cells'])
            ->orderBy('order')->orderBy('id')
            ->get()
            ->map(function (Module $module) {
                return [
                    'title' => $module->title,
                    'order' => (int) $module->order,
                    'published' => (bool) $module->published,
                    'lessons' => $module->lessons->map(function (Lesson $lesson) {
                        return [
                            'title' => $lesson->title,
                            'order' => (int) $lesson->order,
                            'published' => (bool) $lesson->published,
                            'content' => $lesson->content,
                            'content_type' => $lesson->content_type,
                            'attachments' => $lesson->attachments,
                            'cells' => $lesson->cells->map(fn (LessonCell $cell) => [
                                'type' => $cell->type,
                                'content' => $cell->content,
                                'sort_order' => (int) $cell->sort_order,
                            ])->values()->all(),
                        ];
                    })->values()->all(),
                ];
            })
            ->values()
            ->all();

        $payload = [
            'name' => $this->name,
            'description' => $this->description,
            'thumbnail' => $this->thumbnail,
            'price' => (string) $this->price,
            'price_ngn' => $this->price_ngn !== null ? (string) $this->price_ngn : null,
            'price_usd' => $this->price_usd !== null ? (string) $this->price_usd : null,
            'version' => $this->version,
            'meta' => $this->meta,
            'modules' => $modules,
        ];

        return hash('sha256', json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '');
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

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
