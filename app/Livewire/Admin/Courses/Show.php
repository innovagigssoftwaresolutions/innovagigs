<?php

namespace App\Livewire\Admin\Courses;

use App\Models\Course;
use App\Models\CourseReviews;
use App\Models\Enrollment;
use Livewire\Component;

class Show extends Component
{
    public Course $course;

    public ?string $suspendReason = null;
    public bool $confirmingSuspension = false;

    public function mount(Course $course)
    {
        $this->course = $course;
    }

    public function startSuspend(): void
    {
        $this->confirmingSuspension = true;
    }

    public function cancelSuspend(): void
    {
        $this->confirmingSuspension = false;
        $this->suspendReason = null;
    }

    public function suspend(): void
    {
        $this->validate(['suspendReason' => ['nullable', 'string', 'max:500']]);

        $course = $this->course->fresh();

        \Illuminate\Support\Facades\Gate::authorize('update', $course);

        $course->forceFill([
            'suspended_at' => now(),
            'suspension_reason' => $this->suspendReason,
        ])->save();

        $this->course = $course->fresh();
        $this->confirmingSuspension = false;
        $this->suspendReason = null;

        session()->flash('status', 'Course suspended. It is no longer publicly visible or purchasable. Nothing was deleted.');
    }

    public function restore(): void
    {
        $course = $this->course->fresh();

        \Illuminate\Support\Facades\Gate::authorize('update', $course);

        $course->forceFill(['suspended_at' => null, 'suspension_reason' => null])->save();

        $this->course = $course->fresh();

        session()->flash('status', 'Course restored to its previous published/draft state.');
    }

    public function render()
    {
        $course = $this->course->fresh()->load([
            'creator:id,name,email',
            'modules' => fn ($q) => $q->orderBy('order'),
            'modules.lessons' => fn ($q) => $q->orderBy('order'),
            'modules.lessons.cells',
        ]);

        $enrollmentCount = Enrollment::where('course_id', $course->id)->where('active', true)->count();
        $revenue = (float) Enrollment::where('course_id', $course->id)->where('active', true)->sum('price_paid');
        $reviewsCount = CourseReviews::where('course_id', $course->id)->whereNull('hidden_at')->count();
        $averageRating = $reviewsCount > 0
            ? round((float) CourseReviews::where('course_id', $course->id)->whereNull('hidden_at')->avg('rating'), 1)
            : null;

        $moduleCount = $course->modules->count();
        $lessonCount = $course->modules->pluck('lessons')->flatten()->count();
        $cellCount = $course->modules->pluck('lessons')->flatten()->pluck('cells')->flatten()->count();

        return view('livewire.admin.courses.show', compact(
            'course', 'enrollmentCount', 'revenue', 'reviewsCount', 'averageRating',
            'moduleCount', 'lessonCount', 'cellCount'
        ))->layout('components.layouts.admin', ['title' => 'Course — '.$course->name]);
    }
}
