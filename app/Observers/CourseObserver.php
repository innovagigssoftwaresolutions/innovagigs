<?php

namespace App\Observers;

use App\Models\Course;
use App\Services\CourseModeration;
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

        // Course-level fields are part of the moderated content. A creator
        // editing a live course withdraws it from public discovery until an
        // administrator approves the new version.
        if (! $course->wasRecentlyCreated
            && $course->wasChanged(['name', 'description', 'thumbnail', 'price', 'version', 'meta'])) {
            CourseModeration::syncContentState($course);
        }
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
