<?php

namespace App\Livewire\Admin\Users;

use App\Models\Enrollment;
use App\Models\LessonProgress;
use App\Models\User;
use App\Services\CresciasNotifier;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;
use Livewire\WithPagination;

class Show extends Component
{
    use WithPagination;

    public User $customer;

    public ?string $suspendReason = null;

    public bool $confirmingSuspension = false;

    public function mount(User $user)
    {
        $this->customer = $user;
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

        $target = $this->customer->fresh();

        // Centralized primary/self guards (UserPolicy::suspend) with the
        // existing friendly UX: denied attempts become validation errors,
        // never exceptions.
        if (Gate::denies('suspend', $target)) {
            $this->addError(
                'suspendReason',
                $target->isPrimaryAdmin()
                    ? 'The primary admin account cannot be suspended.'
                    : 'You cannot suspend your own account.'
            );

            return;
        }

        if ($target->isPrimaryAdmin()) {
            $this->addError('suspendReason', 'The primary admin account cannot be suspended.');

            return;
        }

        if ($target->id === auth()->id()) {
            $this->addError('suspendReason', 'You cannot suspend your own account.');

            return;
        }

        $target->forceFill([
            'suspended_at' => now(),
            'suspension_reason' => $this->suspendReason,
        ])->save();

        CresciasNotifier::accountSuspended($target, 'account', $this->suspendReason);

        $this->customer = $target->fresh();
        $this->confirmingSuspension = false;
        $this->suspendReason = null;

        session()->flash('status', 'Customer suspended. Protected actions are now blocked server-side.');
    }

    public function unsuspend(): void
    {
        $target = $this->customer->fresh();

        // Silent no-op when not permitted (matches previous behavior).
        if (Gate::denies('suspend', $target)) {
            return;
        }

        if ($target->isPrimaryAdmin()) {
            return;
        }

        $target->forceFill(['suspended_at' => null, 'suspension_reason' => null])->save();

        CresciasNotifier::accountRestored($target, 'account');

        $this->customer = $target->fresh();

        session()->flash('status', 'Customer unsuspended. Normal access restored.');
    }

    public function render()
    {
        $customer = $this->customer->fresh();

        $enrollments = $customer->enrollments()
            ->with(['course:id,name,slug,price,price_ngn,price_usd', 'course.creator:id,name,meta', 'payment:id,currency'])
            ->latest()
            ->paginate(10);

        $completedLessons = LessonProgress::where('user_id', $customer->id)
            ->where('completed', true)
            ->with('lesson:id,title,module_id')
            ->latest('completed_at')
            ->take(15)
            ->get();

        $completedCount = LessonProgress::where('user_id', $customer->id)->where('completed', true)->count();
        $spentByCurrency = $customer->enrollments()
            ->where('active', true)
            ->with('payment:id,currency')
            ->get(['id', 'payment_id', 'price_paid'])
            ->groupBy(fn (Enrollment $enrollment) => $enrollment->payment?->currency ?? 'NGN')
            ->map(fn ($enrollments) => $enrollments->reduce(
                fn (string $total, Enrollment $enrollment) => bcadd($total, (string) $enrollment->price_paid, 2),
                '0.00'
            ));
        $reviewsCount = $customer->courseReviews()->count();

        return view('livewire.admin.users.show', compact(
            'customer', 'enrollments', 'completedLessons', 'completedCount', 'spentByCurrency', 'reviewsCount'
        ))->layout('components.layouts.admin', ['title' => 'Customer — '.$customer->name]);
    }
}
