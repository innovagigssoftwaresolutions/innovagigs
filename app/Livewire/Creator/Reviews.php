<?php

namespace App\Livewire\Creator;

use App\Models\CourseReviews;
use Livewire\Component;
use Livewire\WithPagination;

class Reviews extends Component
{
    use ResolvesCreator, WithPagination;

    public string $courseFilter = 'all';
    public string $ratingFilter = 'all';

    public function updatedCourseFilter(): void
    {
        $this->resetPage();
    }

    public function updatedRatingFilter(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $creator = $this->creatorProfile();
        $courseIds = $creator->courses()->pluck('courses.id');

        $courses = $creator->courses()
            ->withAvg('reviews as reviews_avg_rating', 'rating')
            ->withCount('reviews as reviews_count')
            ->orderBy('name')
            ->get();

        $overallAvg = $courseIds->isNotEmpty()
            ? round((float) CourseReviews::whereIn('course_id', $courseIds)->avg('rating'), 1)
            : null;
        $overallCount = $courseIds->isNotEmpty()
            ? CourseReviews::whereIn('course_id', $courseIds)->count()
            : 0;

        $reviews = $courseIds->isNotEmpty()
            ? CourseReviews::whereIn('course_id', $courseIds)
                ->with(['course:id,name,slug', 'user:id,name'])
                ->when($this->courseFilter !== 'all', fn ($q) => $q->where('course_id', (int) $this->courseFilter))
                ->when($this->ratingFilter !== 'all', fn ($q) => $q->where('rating', (int) $this->ratingFilter))
                ->latest()
                ->paginate(15)
            : CourseReviews::whereRaw('1 = 0')->paginate(15);

        return view('livewire.creator.reviews', compact('courses', 'reviews', 'overallAvg', 'overallCount'))
            ->layout('components.layouts.creator', ['title' => 'Course Reviews']);
    }
}
