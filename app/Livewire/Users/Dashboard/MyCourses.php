<?php

namespace App\Livewire\Users\Dashboard;

use App\Models\User;
use Livewire\Component;
use Illuminate\Support\Facades\Auth;

class MyCourses extends Component
{
    public $courses = [];

    public $recommended = [];

    public function mount()
    {
        $user = User::find(Auth::id());

        $enrollments = $user->enrollments()
            ->with(['course.creator', 'course.modules.lessons'])
            ->orderBy('purchased_at', 'desc')
            ->take(8)
            ->get();

        $completedIds = \App\Models\LessonProgress::where('user_id', $user->id)
            ->where('completed', true)
            ->pluck('lesson_id')
            ->toArray();

        $this->courses = $enrollments->map(function ($enrollment) use ($completedIds) {
            $course = $enrollment->course;
            $creator = $course->creator;

            $lessons = $course->modules
                ->sortBy('order')
                ->pluck('lessons')
                ->flatten()
                ->filter(fn ($l) => $l->published)
                ->values();

            $completed = $lessons->whereIn('id', $completedIds)->count();
            $resume = $lessons->first(fn ($l) => ! in_array($l->id, $completedIds)) ?? $lessons->first();
            $resumeModule = $resume ? $course->modules->firstWhere('id', $resume->module_id) : null;

            return [
                'name' => $course->name,
                'description' => $course->description,
                'progress' => $enrollment->progress_percent,
                'certificate_issued' => $enrollment->certificate_issued,
                'slug' => $course->slug,
                'version' => $course->version,
                'thumbnail' => $course->thumbnail,
                'level' => $course->meta['level'] ?? 'Course',
                'creator_name' => $creator->name ?? 'Unknown Instructor',
                'creator_avatar' => $creator->avatar ?? null,
                'status' => $enrollment->progress_percent == 100 ? 'completed' : ($enrollment->progress_percent > 0 ? 'in_progress' : 'not_started'),
                'total_lessons' => $lessons->count(),
                'completed_lessons' => $completed,
                'resume_lesson_slug' => $resume?->slug,
                'resume_lesson_title' => $resume?->title,
                'resume_module_title' => $resumeModule?->title,
            ];
        })->toArray();

        // Recommendations: published, discoverable courses the learner has not
        // already enrolled in, weighted by genuine review ratings first.
        $enrolledCourseIds = $user->enrollments()->pluck('course_id')->filter()->all();

        $this->recommended = \App\Models\Course::visible()
            ->whereNotIn('id', $enrolledCourseIds)
            ->with([
                'creator:id,name,avatar,meta',
                'modules:id,course_id,published',
                'modules.lessons:id,module_id,published',
            ])
            ->withAvg(['reviews as reviews_avg_rating' => fn ($q) => $q->visible()], 'rating')
            ->withCount(['reviews as reviews_count' => fn ($q) => $q->visible()])
            ->withCount(['enrollments as purchases_count' => fn ($q) => $q->where('active', true)])
            ->orderByDesc('reviews_avg_rating')
            ->orderByDesc('reviews_count')
            ->latest()
            ->take(3)
            ->get()
            ->map(fn ($course) => \App\Support\PublicCourse::toCard($course))
            ->toArray();
    }

    public function render()
    {
        return view('livewire.users.dashboard.my-courses');
    }
}
