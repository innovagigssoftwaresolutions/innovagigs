<?php

namespace App\Livewire\Admin\Courses;

use App\Models\Course;
use App\Models\Lesson;
use Livewire\Component;

/**
 * Read-only learner-style preview for administrators.
 *
 * Bypasses enrolment and publication gates (admins only) so a reviewer can
 * inspect every module, lesson and cell type exactly as it is stored before
 * approving or rejecting the course.
 */
class Preview extends Component
{
    public Course $course;
    public ?Lesson $activeLesson = null;
    public $modules;

    /**
     * The route parameter is deliberately named `lesson` while the component
     * property is `activeLesson`. A typed public property named like the route
     * parameter would make Livewire resolve the slug as a Lesson model key.
     */
    public function mount(Course $course, ?string $lesson = null): void
    {
        \Illuminate\Support\Facades\Gate::authorize('update', $course);

        $this->course = $course->fresh();
        $this->modules = $this->course->modules()
            ->with(['lessons' => fn ($q) => $q->orderBy('order'), 'lessons.cells'])
            ->orderBy('order')
            ->get();

        $flat = $this->flatLessons();

        if ($lesson !== null) {
            $this->activeLesson = $flat->firstWhere('slug', $lesson);

            abort_if($this->activeLesson === null, 404);
        } else {
            $this->activeLesson = $flat->first();
        }
    }

    protected function flatLessons()
    {
        return $this->modules->pluck('lessons')->flatten()->filter()->values();
    }

    public function render()
    {
        $quiz = null;

        if ($this->activeLesson) {
            $this->activeLesson->loadMissing(['cells', 'quizzes.questions.answers']);

            $cellQuizId = $this->activeLesson->cells
                ->firstWhere('type', 'quiz')?->content['quiz_id'] ?? null;

            $query = $this->activeLesson->quizzes()->with('questions.answers');
            if ($cellQuizId) {
                $query->where('quizzes.id', $cellQuizId);
            }

            $quiz = $query->first();
        }

        $flat = $this->flatLessons();
        $index = $this->activeLesson ? $flat->search(fn ($l) => $l->id === $this->activeLesson->id) : false;

        $previousLesson = ($index !== false && isset($flat[$index - 1])) ? $flat[$index - 1] : null;
        $nextLesson = ($index !== false && isset($flat[$index + 1])) ? $flat[$index + 1] : null;

        return view('livewire.admin.courses.preview', [
            'lesson' => $this->activeLesson,
            'quiz' => $quiz,
            'previousLesson' => $previousLesson,
            'nextLesson' => $nextLesson,
        ])->layout('components.layouts.admin', ['title' => 'Preview - '.$this->course->name]);
    }
}
