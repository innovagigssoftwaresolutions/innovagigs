<?php

namespace App\Livewire\Admin\Courses;

use App\Models\Course;
use App\Models\Creators;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination;

    public string $search = '';
    public string $status = 'all';
    public string $creator = 'all';

    public function mount(): void
    {
        $requested = (string) request()->query('status', 'all');

        if (in_array($requested, [
            'published', 'draft', 'suspended', 'pending_review',
            'changes_requested', 'rejected', 'unpublished_changes',
        ], true)) {
            $this->status = $requested;
        }
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    public function updatedCreator(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $courses = Course::query()
            ->with(['creator:id,name,email'])
            ->when(trim($this->search) !== '', function ($q) {
                $term = '%'.trim($this->search).'%';
                $q->where(fn ($w) => $w->where('name', 'like', $term)->orWhere('slug', 'like', $term));
            })
            ->when($this->status === 'published', fn ($q) => $q->where('published', true)->where('moderation_status', Course::STATUS_PUBLISHED)->whereNull('suspended_at'))
            ->when($this->status === 'draft', fn ($q) => $q->where('moderation_status', Course::STATUS_DRAFT)->whereNull('suspended_at'))
            ->when($this->status === 'suspended', fn ($q) => $q->whereNotNull('suspended_at'))
            ->when($this->status === 'pending_review', fn ($q) => $q->where('moderation_status', Course::STATUS_PENDING_REVIEW))
            ->when($this->status === 'changes_requested', fn ($q) => $q->where('moderation_status', Course::STATUS_CHANGES_REQUESTED))
            ->when($this->status === 'rejected', fn ($q) => $q->where('moderation_status', Course::STATUS_REJECTED))
            ->when($this->status === 'unpublished_changes', fn ($q) => $q->where('moderation_status', Course::STATUS_UNPUBLISHED_CHANGES))
            ->when($this->creator !== 'all', fn ($q) => $q->where('creator_id', (int) $this->creator))
            ->withCount(['modules', 'lessons', 'enrollments', 'reviews'])
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $creators = Creators::orderBy('name')->get(['id', 'name']);

        $pendingCount = Course::where('moderation_status', Course::STATUS_PENDING_REVIEW)->count();

        return view('livewire.admin.courses.index', compact('courses', 'creators', 'pendingCount'))
            ->layout('components.layouts.admin', ['title' => 'Courses']);
    }
}
