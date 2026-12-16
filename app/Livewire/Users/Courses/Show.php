<?php

namespace App\Livewire\Users\Courses;

use Livewire\Component;
use App\Models\Enrollment;
use Illuminate\Support\Facades\Auth;

class Show extends Component
{
    public $courses = [];

    public function mount()
    {
        $this->loadCourses();
    }

    public function loadCourses()
    {
        $user = Auth::user();

        // Fetch last 10 enrolled courses with progress and creator details
        // (column-limited: cards only need identity + published structure).
        $enrollments = Enrollment::with([
                'course.creator:id,name,avatar,meta',
                'course.modules:id,course_id,order,published',
                'course.modules.lessons:id,module_id,published',
            ])
            ->where('user_id', $user->id)
            ->latest()
            ->take(10)
            ->get();

        // Scope completion flags to these 10 courses (never pluck the user's
        // entire lifetime history into memory).
        $visibleLessonIds = $enrollments
            ->pluck('course.modules')->flatten()
            ->pluck('lessons')->flatten()->pluck('id')->unique();

        $completedIds = $visibleLessonIds->isNotEmpty()
            ? \App\Models\LessonProgress::where('user_id', $user->id)
                ->whereIn('lesson_id', $visibleLessonIds)
                ->where('completed', true)
                ->pluck('lesson_id')
                ->toArray()
            : [];

        $this->courses = $enrollments
            ->map(function ($enrollment) use ($completedIds) {
                $course = $enrollment->course;
                $creator = $course->creator; // Access the creator model through the course

                $lessons = $course->modules
                    ->sortBy('order')
                    ->pluck('lessons')
                    ->flatten()
                    ->filter(fn ($l) => $l->published)
                    ->values();

                $progress = $enrollment->progress_percent ?? 0;

                return [
                    'id' => $course->id,
                    'name' => $course->name,
                    'slug' => $course->slug,
                    'price' => $enrollment->price_paid,
                    'description' => $course->description,
                    'thumbnail' => $course->thumbnail,
                    'version' => $course->version ?? '1.0',
                    'progress' => $progress,
                    'level' => $course->meta['level'] ?? 'Course',
                    'status' => $progress == 100 ? 'completed' : ($progress > 0 ? 'in_progress' : 'not_started'),

                    // NEW: Creator Details
                    'creator_name' => $creator->name ?? 'Guest Instructor',
                    'creator_avatar' => $creator->avatar ?? null,

                    'total_lessons' => $lessons->count(),
                    'completed_lessons' => $lessons->whereIn('id', $completedIds)->count(),
                ];
            })
            ->toArray();
    }

    public function render()
    {
        return view('livewire.users.courses.show');
    }
}
