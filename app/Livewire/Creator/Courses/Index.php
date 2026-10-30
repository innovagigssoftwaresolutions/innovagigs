<?php

namespace App\Livewire\Creator\Courses;

use App\Livewire\Creator\ResolvesCreator;
use Livewire\Component;

class Index extends Component
{
    use ResolvesCreator;

    public string $filter = 'all';

    public function setFilter(string $filter): void
    {
        $this->filter = in_array($filter, ['all', 'published', 'drafts'], true) ? $filter : 'all';
    }

    public function render()
    {
        $courses = $this->creatorProfile()->courses()
            ->withCount(['modules', 'lessons'])
            ->when($this->filter === 'published', fn ($q) => $q->where('published', true))
            ->when($this->filter === 'drafts', fn ($q) => $q->where('published', false))
            ->latest()
            ->get();

        return view('livewire.creator.courses.index', compact('courses'))
            ->layout('components.layouts.creator', ['title' => 'My Courses']);
    }
}
