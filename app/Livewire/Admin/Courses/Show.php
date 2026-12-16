<?php

namespace App\Livewire\Admin\Courses;

use App\Models\Course;
use App\Models\CourseReviews;
use App\Models\Enrollment;
use App\Models\Payment;
use App\Services\CourseModeration;
use Livewire\Component;

class Show extends Component
{
    public Course $course;

    public ?string $suspendReason = null;
    public bool $confirmingSuspension = false;

    /** Moderation decision UI: 'reject' | 'changes' | null */
    public ?string $decisionMode = null;
    public string $decisionReason = '';

    public function mount(Course $course)
    {
        $this->course = $course;
    }

    // ---------- moderation decisions ----------

    public function startDecision(string $mode): void
    {
        $this->decisionMode = in_array($mode, ['reject', 'changes'], true) ? $mode : null;
        $this->decisionReason = '';
        $this->resetErrorBag();
    }

    public function cancelDecision(): void
    {
        $this->decisionMode = null;
        $this->decisionReason = '';
    }

    public function approve(): void
    {
        $course = $this->course->fresh();

        \Illuminate\Support\Facades\Gate::authorize('update', $course);

        app(CourseModeration::class)->approve($course, auth()->user());

        $this->course = $course->fresh();
        $this->decisionMode = null;
        $this->decisionReason = '';

        session()->flash('status', 'Course approved and published. The creator was notified by email.');
    }

    public function reject(): void
    {
        $this->validate([
            'decisionReason' => ['required', 'string', 'max:2000'],
        ], [
            'decisionReason.required' => 'A rejection reason is required so the creator knows what to fix.',
        ]);

        $course = $this->course->fresh();

        \Illuminate\Support\Facades\Gate::authorize('update', $course);

        app(CourseModeration::class)->reject($course, auth()->user(), $this->decisionReason);

        $this->course = $course->fresh();
        $this->decisionMode = null;
        $this->decisionReason = '';

        session()->flash('status', 'Course rejected. The creator can revise and resubmit it.');
    }

    public function requestChanges(): void
    {
        $this->validate([
            'decisionReason' => ['required', 'string', 'max:2000'],
        ], [
            'decisionReason.required' => 'Feedback is required so the creator knows what to improve.',
        ]);

        $course = $this->course->fresh();

        \Illuminate\Support\Facades\Gate::authorize('update', $course);

        app(CourseModeration::class)->requestChanges($course, auth()->user(), $this->decisionReason);

        $this->course = $course->fresh();
        $this->decisionMode = null;
        $this->decisionReason = '';

        session()->flash('status', 'Changes requested. The creator can update and resubmit the course.');
    }

    // ---------- suspension ----------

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

        \App\Services\CresciasNotifier::courseSuspended($course, $this->suspendReason);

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
            'creator:id,user_id,name,email,meta',
            'creator.user:id,email',
            'reviewer:id,name',
            'modules' => fn ($q) => $q->orderBy('order'),
            'modules.lessons' => fn ($q) => $q->orderBy('order'),
            'modules.lessons.cells',
        ]);

        $enrollmentCount = Enrollment::where('course_id', $course->id)->where('active', true)->count();
        $settledSalesByCurrency = Payment::query()
            ->where('course_id', $course->id)
            ->where('status', Payment::SUCCESSFUL)
            ->whereNotNull('settlement_currency')
            ->selectRaw('settlement_currency, SUM(settlement_amount) AS total')
            ->groupBy('settlement_currency')
            ->pluck('total', 'settlement_currency');
        $reviewsCount = CourseReviews::where('course_id', $course->id)->whereNull('hidden_at')->count();
        $averageRating = $reviewsCount > 0
            ? round((float) CourseReviews::where('course_id', $course->id)->whereNull('hidden_at')->avg('rating'), 1)
            : null;

        $moduleCount = $course->modules->count();
        $lessonCount = $course->modules->pluck('lessons')->flatten()->count();
        $cellCount = $course->modules->pluck('lessons')->flatten()->pluck('cells')->flatten()->count();

        $creatorEmail = strtolower((string) ($course->creator?->email ?: $course->creator?->user?->email));

        $isSelfLinked = $course->creator !== null && (
            (int) $course->creator->user_id === (int) auth()->id()
            || ($creatorEmail !== '' && $creatorEmail === strtolower((string) auth()->user()->email))
        );

        return view('livewire.admin.courses.show', compact(
            'course', 'enrollmentCount', 'settledSalesByCurrency', 'reviewsCount', 'averageRating',
            'moduleCount', 'lessonCount', 'cellCount', 'isSelfLinked'
        ))->layout('components.layouts.admin', ['title' => 'Course — '.$course->name]);
    }
}
