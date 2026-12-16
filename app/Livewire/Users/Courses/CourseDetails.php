<?php

namespace App\Livewire\Users\Courses;

use App\Models\Course;
use Livewire\Component;
use App\Models\LessonProgress;
use Illuminate\Support\Facades\Gate;

class CourseDetails extends Component
{
    public string $slug;
    public Course $course;

    public array $completedLessonIds = [];
    public array $moduleStats = [];
    public int $totalLessons = 0;
    public int $completedLessons = 0;
    public int $progressPercent = 0;
    public ?string $resumeLessonSlug = null;
    public ?string $resumeLessonTitle = null;

    public function hydrate(): void
    {
        if (! $this->course->published) {
            abort_unless(
                (bool) ($this->course->meta['development_only'] ?? false),
                404
            );
            Gate::authorize('learn-course', $this->course);
        }
    }

    public function mount(string $slug)
    {
        $this->slug = $slug;

        $this->course = Course::with([
            'creator:id,name,avatar,bio,meta',
            'modules' => function ($q) {
                $q->where('published', true)
                    ->orderBy('order');
            },
            'modules.lessons' => function ($q) {
                $q->where('published', true)
                    ->orderBy('order');
            },
            'modules.lessons.quizzes',
        ])
            ->where('slug', $slug)
            ->firstOrFail();

        if (! $this->course->published) {
            abort_unless(
                (bool) ($this->course->meta['development_only'] ?? false),
                404
            );
            Gate::authorize('learn-course', $this->course);
        }

        $lessonIds = $this->course->modules->pluck('lessons')->flatten()->pluck('id');

        $this->completedLessonIds = $lessonIds->isNotEmpty()
            ? LessonProgress::where('user_id', auth()->id())
                ->whereIn('lesson_id', $lessonIds)
                ->where('completed', true)
                ->pluck('lesson_id')
                ->toArray()
            : [];

        foreach ($this->course->modules as $module) {
            $total = $module->lessons->count();
            $done = $module->lessons->whereIn('id', $this->completedLessonIds)->count();

            $this->moduleStats[$module->id] = [
                'total' => $total,
                'done' => $done,
                'percent' => $total > 0 ? (int) round($done / $total * 100) : 0,
            ];

            $this->totalLessons += $total;
            $this->completedLessons += $done;

            if (! $this->resumeLessonSlug) {
                $next = $module->lessons->first(fn ($l) => ! in_array($l->id, $this->completedLessonIds));
                if ($next) {
                    $this->resumeLessonSlug = $next->slug;
                    $this->resumeLessonTitle = $next->title;
                }
            }
        }

        $first = $this->course->modules->first()?->lessons->first();
        $this->resumeLessonSlug ??= $first?->slug;
        $this->resumeLessonTitle ??= $first?->title;

        $this->progressPercent = $this->totalLessons > 0
            ? (int) round($this->completedLessons / $this->totalLessons * 100)
            : 0;
    }

    public function render()
    {
        return view('livewire.users.courses.course-details');
    }
}
