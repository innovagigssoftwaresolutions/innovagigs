<?php

namespace App\Livewire\Admin\Creators;

use App\Models\CourseReviews;
use App\Models\Creators;
use App\Models\Enrollment;
use App\Models\Payment;
use App\Models\User;
use Livewire\Component;

class Show extends Component
{
    public Creators $creator;

    public ?string $suspendReason = null;
    public bool $suspendContent = false;
    public bool $confirmingSuspension = false;
    public bool $restoreContent = true;

    public function mount(Creators $creator)
    {
        $this->creator = $creator;
    }

    protected function linkedUser(): ?User
    {
        $creator = $this->creator->fresh();

        return User::where('id', $creator->user_id)->first()
            ?? User::where('email', $creator->email)->first();
    }

    public function startSuspend(): void
    {
        $this->confirmingSuspension = true;
    }

    public function cancelSuspend(): void
    {
        $this->confirmingSuspension = false;
        $this->suspendReason = null;
        $this->suspendContent = false;
    }

    public function suspend(): void
    {
        $this->validate(['suspendReason' => ['nullable', 'string', 'max:500']]);

        $user = $this->linkedUser();

        if ($user) {
            // Centralized primary/self guards (UserPolicy::suspend) with
            // the existing friendly UX (validation error, not exception).
            if (\Illuminate\Support\Facades\Gate::denies('suspend', $user)) {
                $this->addError(
                    'suspendReason',
                    $user->isPrimaryAdmin()
                        ? 'This creator is linked to the primary admin account and cannot be suspended.'
                        : 'You cannot suspend your own account.'
                );

                return;
            }
        }

        if (! $user) {
            $this->addError('suspendReason', 'No linked user account found for this creator — nothing was suspended.');

            return;
        }

        if ($user->isPrimaryAdmin()) {
            $this->addError('suspendReason', 'This creator is linked to the primary admin account and cannot be suspended.');

            return;
        }

        if ($user->id === auth()->id()) {
            $this->addError('suspendReason', 'You cannot suspend your own account.');

            return;
        }

        $user->forceFill([
            'suspended_at' => now(),
            'suspension_reason' => $this->suspendReason,
        ])->save();

        \App\Services\CresciasNotifier::accountSuspended($user, 'creator account', $this->suspendReason);

        // Explicit choice only: suspend published content as well, or creator only.
        // Auto-suspended courses are tagged so unsuspension restores ONLY those —
        // content an admin suspended independently is never auto-republished.
        if ($this->suspendContent) {
            $marker = 'Creator suspension'.($this->suspendReason ? ': '.$this->suspendReason : '');

            $this->creator->courses()
                ->where('published', true)
                ->whereNull('suspended_at')
                ->update(['suspended_at' => now(), 'suspension_reason' => $marker]);
        }

        $this->creator = $this->creator->fresh();
        $this->confirmingSuspension = false;
        $this->suspendReason = null;
        $this->suspendContent = false;

        session()->flash('status', 'Creator suspended. The workspace is now blocked server-side.');
    }

    public function unsuspend(): void
    {
        $user = $this->linkedUser();

        // Policy-guarded user restore; content restore below stays independent
        // (matches previous behavior where content could restore on its own).
        $mayTouchUser = ! $user || \Illuminate\Support\Facades\Gate::allows('suspend', $user);

        if ($user && $mayTouchUser && ! $user->isPrimaryAdmin() && $user->id !== auth()->id()) {
            $user->forceFill(['suspended_at' => null, 'suspension_reason' => null])->save();
            \App\Services\CresciasNotifier::accountRestored($user, 'creator account');
        }

        // Restore ONLY content auto-suspended with this creator (tagged reason).
        if ($this->restoreContent) {
            $this->creator->courses()
                ->whereNotNull('suspended_at')
                ->where('suspension_reason', 'like', 'Creator suspension%')
                ->update(['suspended_at' => null, 'suspension_reason' => null]);
        }

        $this->creator = $this->creator->fresh();

        session()->flash('status', 'Creator unsuspended. Normal access restored.');
    }

    public function render()
    {
        $creator = $this->creator->fresh()->load(['user:id,name,email,suspended_at']);
        $user = $this->linkedUser();

        $courseIds = $creator->courses()->pluck('courses.id');

        $courses = $creator->courses()->withCount(['modules', 'lessons'])->latest()->take(20)->get();
        $totalCourses = $creator->courses()->count();
        $publishedCourses = $creator->courses()->where('published', true)->whereNull('suspended_at')->count();

        $purchases = $courseIds->isNotEmpty()
            ? Enrollment::whereIn('course_id', $courseIds)->with(['user:id,name,email', 'course:id,name', 'payment:id,currency'])->latest()->take(10)->get()
            : collect();
        $purchaseCount = $courseIds->isNotEmpty() ? Enrollment::whereIn('course_id', $courseIds)->where('active', true)->count() : 0;
        $earningsByCurrency = $courseIds->isNotEmpty()
            ? Payment::query()
                ->where('creator_id', $creator->id)
                ->where('status', Payment::SUCCESSFUL)
                ->whereNotNull('settlement_currency')
                ->selectRaw('settlement_currency, SUM(educator_net) AS total')
                ->groupBy('settlement_currency')
                ->pluck('total', 'settlement_currency')
            : collect();

        $reviewsCount = $courseIds->isNotEmpty() ? CourseReviews::whereIn('course_id', $courseIds)->whereNull('hidden_at')->count() : 0;
        $averageRating = ($courseIds->isNotEmpty() && $reviewsCount > 0)
            ? round((float) CourseReviews::whereIn('course_id', $courseIds)->whereNull('hidden_at')->avg('rating'), 1)
            : null;

        return view('livewire.admin.creators.show', compact(
            'creator', 'user', 'courses', 'totalCourses', 'publishedCourses',
            'purchases', 'purchaseCount', 'earningsByCurrency', 'reviewsCount', 'averageRating'
        ))->layout('components.layouts.admin', ['title' => 'Creator — '.$creator->name]);
    }
}
