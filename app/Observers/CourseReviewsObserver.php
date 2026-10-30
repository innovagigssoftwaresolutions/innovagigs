<?php

namespace App\Observers;

use App\Models\CourseReviews;
use Illuminate\Support\Facades\Cache;

/** Ratings drive the homepage "top rated" section. */
class CourseReviewsObserver
{
    public function saved(CourseReviews $review): void
    {
        Cache::forget('home:top_rated');
    }

    public function deleted(CourseReviews $review): void
    {
        Cache::forget('home:top_rated');
    }
}
