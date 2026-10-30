<?php

namespace App\Livewire\Creator;

use App\Models\Enrollment;
use Livewire\Component;
use Livewire\WithPagination;

class Purchases extends Component
{
    use ResolvesCreator, WithPagination;

    public function render()
    {
        $creator = $this->creatorProfile();
        $courseIds = $creator->courses()->pluck('courses.id');

        $enrollments = $courseIds->isNotEmpty()
            ? Enrollment::whereIn('course_id', $courseIds)
                ->with(['course', 'user'])
                ->latest()
                ->paginate(20)
            : Enrollment::whereRaw('1 = 0')->paginate(20);

        return view('livewire.creator.purchases', compact('enrollments'))
            ->layout('components.layouts.creator', ['title' => 'Purchases']);
    }
}
