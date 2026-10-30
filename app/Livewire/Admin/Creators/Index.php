<?php

namespace App\Livewire\Admin\Creators;

use App\Models\Creators;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination;

    public string $search = '';
    public string $status = 'all';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $creators = Creators::query()
            ->with(['user:id,name,email,suspended_at'])
            ->when(trim($this->search) !== '', function ($q) {
                $term = '%'.trim($this->search).'%';
                $q->where(fn ($w) => $w->where('name', 'like', $term)->orWhere('email', 'like', $term));
            })
            ->when($this->status === 'suspended', fn ($q) => $q->whereHas('user', fn ($u) => $u->whereNotNull('suspended_at')))
            ->when($this->status === 'active', fn ($q) => $q->where(fn ($w) => $w->whereDoesntHave('user')->orWhereHas('user', fn ($u) => $u->whereNull('suspended_at'))))
            ->withCount([
                'courses',
                'courses as published_count' => fn ($q) => $q->where('published', true)->whereNull('suspended_at'),
                'courses as reviews_count' => fn ($q) => $q->join('course_reviews', 'course_reviews.course_id', '=', 'courses.id'),
            ])
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('livewire.admin.creators.index', compact('creators'))
            ->layout('components.layouts.admin', ['title' => 'Creators']);
    }
}
