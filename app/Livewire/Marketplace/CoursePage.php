<?php

namespace App\Livewire\Marketplace;

use App\Models\Course;
use App\Models\CourseReviews;
use App\Models\Enrollment;
use App\Models\LessonProgress;
use App\Support\PublicCourse;
use App\Support\Seo;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class CoursePage extends Component
{
    public Course $course;
    public bool $enrolled = false;
    public ?string $resumeSlug = null;
    public int $totalLessons = 0;
    public int $moduleCount = 0;
    public array $educator = [];
    public array $related = [];

    // Reviews state
    public ?float $averageRating = null;
    public int $reviewsCount = 0;
    public array $reviews = [];
    public ?int $rating = null;
    public ?string $review = null;
    public bool $canReview = false;
    public bool $hasReviewed = false;
    public bool $editingReview = false;

    /**
     * Per-request guard: public $course hydrates from the client payload.
     * Draft/suspended courses stay invisible to non-owners on every update.
     */
    public function hydrate(): void
    {
        \Illuminate\Support\Facades\Gate::authorize('view', $this->course);
    }

    public function mount(string $slug)
    {
        // Public catalog pages only expose visible courses, but an enrolled
        // learner may still need the detail page for a private course (for
        // example to review it from their dashboard). Authorization below
        // decides access; an unknown slug always 404s.
        $this->course = Course::where('slug', $slug)
            ->with([
                'creator:id,name,avatar,bio,meta',
                'modules' => fn ($q) => $q->select('id', 'course_id', 'title', 'slug', 'order', 'published')->where('published', true)->orderBy('order')->orderBy('id'),
                'modules.lessons' => fn ($q) => $q->select('id', 'module_id', 'title', 'slug', 'order', 'published')->where('published', true)->orderBy('order')->orderBy('id'),
            ])
            ->firstOrFail();

        \Illuminate\Support\Facades\Gate::authorize('view', $this->course);

        $this->moduleCount = $this->course->modules->count();
        $this->totalLessons = $this->course->modules->pluck('lessons')->flatten()->count();

        if (Auth::check()) {
            $this->enrolled = Enrollment::where('user_id', Auth::id())
                ->where('course_id', $this->course->id)
                ->exists();

            if ($this->enrolled) {
                $lessonIds = $this->course->modules->pluck('lessons')->flatten()->pluck('id');
                $done = $lessonIds->isNotEmpty()
                    ? LessonProgress::where('user_id', Auth::id())
                        ->whereIn('lesson_id', $lessonIds)
                        ->where('completed', true)
                        ->pluck('lesson_id')
                        ->toArray()
                    : [];

                foreach ($this->course->modules as $module) {
                    $next = $module->lessons->first(fn ($l) => ! in_array($l->id, $done));
                    if ($next) {
                        $this->resumeSlug = $next->slug;
                        break;
                    }
                }
                $this->resumeSlug ??= $this->course->modules->first()?->lessons->first()?->slug;
            }
        }

        $creator = $this->course->creator;
        $this->educator = [
            'name' => $creator->name ?? 'Instructor',
            'avatar' => $creator->avatar ?? null,
            'bio' => $creator->bio ?? null,
        ];

        $this->related = Course::visible()
            ->where('id', '!=', $this->course->id)
            ->with(['creator:id,name,avatar,meta', 'modules:id,course_id,published', 'modules.lessons:id,module_id,published'])
            ->withAvg(['reviews as reviews_avg_rating' => fn ($q) => $q->visible()], 'rating')
            ->withCount(['reviews as reviews_count' => fn ($q) => $q->visible()])
            ->latest()
            ->take(3)
            ->get()
            ->map(fn ($c) => PublicCourse::toCard($c))
            ->toArray();

        $this->loadReviews();
    }

    protected function loadReviews(): void
    {
        // Hidden (moderated) reviews never appear publicly.
        $agg = CourseReviews::where('course_id', $this->course->id)->visible()
            ->selectRaw('COUNT(*) as cnt, AVG(rating) as avg_rating')
            ->first();

        $this->reviewsCount = (int) ($agg->cnt ?? 0);
        $this->averageRating = $agg->avg_rating !== null ? round((float) $agg->avg_rating, 1) : null;

        $this->reviews = CourseReviews::where('course_id', $this->course->id)->visible()
            ->with('user:id,name')
            ->latest()
            ->take(10)
            ->get()
            ->map(fn ($r) => [
                'id' => $r->id,
                'rating' => (int) $r->rating,
                'review' => $r->review,
                'user_name' => $r->user->name ?? 'Learner',
                'created_at' => $r->created_at,
            ])
            ->toArray();

        $this->canReview = false;
        $this->hasReviewed = false;

        if (Auth::check()) {
            $this->canReview = Enrollment::where('user_id', Auth::id())
                ->where('course_id', $this->course->id)
                ->where('active', true)
                ->exists();

            $existing = CourseReviews::where('course_id', $this->course->id)
                ->where('user_id', Auth::id())
                ->first();

            if ($existing) {
                $this->hasReviewed = true;
                if (! $this->editingReview) {
                    $this->rating = (int) $existing->rating;
                    $this->review = $existing->review;
                }
            }
        }
    }

    public function startEdit(): void
    {
        $this->editingReview = true;
    }

    public function cancelEdit(): void
    {
        $this->editingReview = false;
        $existing = CourseReviews::where('course_id', $this->course->id)
            ->where('user_id', Auth::id())
            ->first();
        $this->rating = $existing ? (int) $existing->rating : null;
        $this->review = $existing?->review;
    }

    public function setRating(int $value): void
    {
        if ($value >= 1 && $value <= 5) {
            $this->rating = $value;
            $this->editingReview = true;
        }
    }

    public function saveReview()
    {
        if (! Auth::check()) {
            $this->redirect(route('login'), navigate: true);
            return;
        }

        // Server-side eligibility: must hold an active enrollment for this course.
        $eligible = Enrollment::where('user_id', Auth::id())
            ->where('course_id', $this->course->id)
            ->where('active', true)
            ->exists();

        abort_unless($eligible, 403, 'Only enrolled learners can review this course.');

        // Policy: active enrollment for this course (CourseReviewsPolicy::create).
        \Illuminate\Support\Facades\Gate::authorize(
            'create', [\App\Models\CourseReviews::class, $this->course]
        );

        $validated = $this->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'review' => ['nullable', 'string', 'max:2000'],
        ]);

        CourseReviews::updateOrCreate(
            ['course_id' => $this->course->id, 'user_id' => Auth::id()],
            ['rating' => $validated['rating'], 'review' => $validated['review'] ?? null]
        );

        $this->editingReview = false;
        $this->loadReviews();

        session()->flash('review_status', 'Thanks — your review has been saved.');
    }

    public function render()
    {
        $isPublic = $this->course->isVisible();

        if ($isPublic) {
            $this->course->setAttribute('rating_avg', $this->averageRating);
            $this->course->setAttribute('review_count', $this->reviewsCount);
        }

        // Recomputed server-side on every render; never taken from client state.
        $hasAccess = Auth::check() && \App\Support\Entitlement::canLearn(Auth::user(), $this->course);

        return view('livewire.marketplace.course-page', [
            'hasAccess' => $hasAccess,
            'previewLessonIds' => $hasAccess ? [] : \App\Support\CoursePreview::previewLessonIds($this->course),
        ])
            ->layout('components.layouts.public', [
                'title' => $this->course->name,
                'description' => $this->course->description,
                'canonical' => Seo::courseUrl($this->course),
                'ogImage' => $this->course->thumbnail,
                'ogImageAlt' => $this->course->name,
                'ogType' => 'article',
                'robots' => $isPublic ? 'index, follow' : 'noindex, nofollow',
                'structuredData' => $isPublic ? Seo::courseStructuredData($this->course) : null,
            ]);
    }
}
