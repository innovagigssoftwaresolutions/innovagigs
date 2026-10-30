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
            ->when($this->status === 'published', fn ($q) => $q->where('published', true)->whereNull('suspended_at'))
            ->when($this->status === 'draft', fn ($q) => $q->where('published', false)->whereNull('suspended_at'))
            ->when($this->status === 'suspended', fn ($q) => $q->whereNotNull('suspended_at'))
            ->when($this->creator !== 'all', fn ($q) => $q->where('creator_id', (int) $this->creator))
            ->withCount(['modules', 'lessons', 'enrollments', 'reviews'])
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $creators = Creators::orderBy('name')->get(['id', 'name']);

        return view('livewire.admin.courses.index', compact('courses', 'creators'))
            ->layout('components.layouts.admin', ['title' => 'Courses']);
    }
}
