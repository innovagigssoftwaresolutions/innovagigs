<?php

namespace App\Livewire\Creator;

use App\Models\CourseReviews;
use App\Models\Enrollment;
use Livewire\Component;

class Dashboard extends Component
{
    use ResolvesCreator;

    public function render()
    {
        $creator = $this->creatorProfile();

        // Cached 5 min per creator: 8-9 aggregate queries per render is the
        // heaviest creator query path. Stats may lag ≤5 min; recent reviews
        // stay fresh because the list itself is small and cached with stats.
        $stats = \Illuminate\Support\Facades\Cache::remember(
            'creator:dashboard:'.$creator->id, 300, function () use ($creator) {
                $courseIds = $creator->courses()->pluck('courses.id');

                $total = $creator->courses()->count();
                $published = $creator->courses()->where('published', true)->count();

                return [
                    'courseIds' => $courseIds->toArray(),
                    'total' => $total,
                    'published' => $published,
                    'drafts' => $total - $published,
                    'learners' => $courseIds->isNotEmpty()
                        ? Enrollment::whereIn('course_id', $courseIds)->where('active', true)->count()
                        : 0,
                    'income' => $courseIds->isNotEmpty()
                        ? (float) Enrollment::whereIn('course_id', $courseIds)->where('active', true)->sum('price_paid')
                        : 0.0,
                    'reviewsCount' => $courseIds->isNotEmpty()
                        ? CourseReviews::whereIn('course_id', $courseIds)->count()
                        : 0,
                    'averageRating' => ($courseIds->isNotEmpty() && CourseReviews::whereIn('course_id', $courseIds)->exists())
                        ? round((float) CourseReviews::whereIn('course_id', $courseIds)->avg('rating'), 1)
                        : null,
                ];
            }
        );

        $courses = $creator->courses()
            ->withCount(['modules', 'lessons'])
            ->latest()
            ->take(8)
            ->get();

        $recentReviews = ! empty($stats['courseIds'])
            ? CourseReviews::whereIn('course_id', $stats['courseIds'])
                ->with(['course:id,name', 'user:id,name'])
                ->latest()
                ->take(3)
                ->get()
            : collect();

        $total = $stats['total'];
        $published = $stats['published'];
        $drafts = $stats['drafts'];
        $learners = $stats['learners'];
        $income = $stats['income'];
        $reviewsCount = $stats['reviewsCount'];
        $averageRating = $stats['averageRating'];

        return view('livewire.creator.dashboard', compact(
            'courses', 'total', 'published', 'drafts', 'learners', 'income',
            'reviewsCount', 'averageRating', 'recentReviews'
        ))->layout('components.layouts.creator', ['title' => 'Creator Dashboard']);
    }
}
