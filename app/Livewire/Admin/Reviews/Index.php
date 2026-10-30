<?php

namespace App\Livewire\Admin\Reviews;

use App\Models\Course;
use App\Models\CourseReviews;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination;

    public string $search = '';
    public string $status = 'all';
    public string $rating = 'all';

    public ?int $hidingId = null;
    public ?string $hideReason = null;

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    public function updatedRating(): void
    {
        $this->resetPage();
    }

    public function startHide(int $id): void
    {
        $this->hidingId = $id;
        $this->hideReason = null;
    }

    public function cancelHide(): void
    {
        $this->hidingId = null;
        $this->hideReason = null;
    }

    public function hide(): void
    {
        $this->validate(['hideReason' => ['nullable', 'string', 'max:500']]);

        $review = CourseReviews::findOrFail($this->hidingId);

        \Illuminate\Support\Facades\Gate::authorize('moderate', $review);

        $review->forceFill(['hidden_at' => now(), 'hidden_reason' => $this->hideReason])->save();

        $this->hidingId = null;
        $this->hideReason = null;

        session()->flash('status', 'Review hidden from public pages. It was not deleted.');
    }

    public function unhide(int $id): void
    {
        $review = CourseReviews::findOrFail($id);

        \Illuminate\Support\Facades\Gate::authorize('moderate', $review);

        $review->forceFill(['hidden_at' => null, 'hidden_reason' => null])->save();

        session()->flash('status', 'Review restored to public pages.');
    }

    public function render()
    {
        $reviews = CourseReviews::query()
            ->with(['course:id,name', 'user:id,name,email', 'course.creator:id,name'])
            ->when(trim($this->search) !== '', function ($q) {
                $term = '%'.trim($this->search).'%';
                $q->where(fn ($w) => $w->where('review', 'like', $term)
                    ->orWhereHas('course', fn ($c) => $c->where('name', 'like', $term))
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', $term)));
            })
            ->when($this->status === 'visible', fn ($q) => $q->whereNull('hidden_at'))
            ->when($this->status === 'hidden', fn ($q) => $q->whereNotNull('hidden_at'))
            ->when($this->rating !== 'all', fn ($q) => $q->where('rating', (int) $this->rating))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('livewire.admin.reviews.index', compact('reviews'))
            ->layout('components.layouts.admin', ['title' => 'Reviews']);
    }
}
