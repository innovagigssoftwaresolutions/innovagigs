<?php

namespace App\Observers;

use App\Models\Course;
use Illuminate\Support\Facades\Cache;

/**
 * Homepage + browse filters depend on course visibility/content.
 * Clear the affected keys on any write (TTL is the backstop).
 */
class CourseObserver
{
    public function saved(Course $course): void
    {
        $this->flush();
    }

    public function deleted(Course $course): void
    {
        $this->flush();
    }

    private function flush(): void
    {
        Cache::forget('home:top_rated');
        Cache::forget('home:latest');
        Cache::forget('home:most_purchased');
        Cache::forget('home:educators');
        Cache::forget('home:counts');
        Cache::forget('browse:levels');
        Cache::forget('browse:educators');
        Cache::forget('nav:courses');
    }
}
