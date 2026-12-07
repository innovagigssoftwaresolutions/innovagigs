<?php

namespace App\Observers;

use App\Models\Enrollment;
use Illuminate\Support\Facades\Cache;

/**
 * The homepage "Most purchased" section depends on active enrolments.
 * Clear the cached section whenever a purchase is created or updated.
 */
class EnrollmentObserver
{
    public function saved(Enrollment $enrollment): void
    {
        Cache::forget('home:most_purchased');
    }

    public function deleted(Enrollment $enrollment): void
    {
        Cache::forget('home:most_purchased');
    }
}
