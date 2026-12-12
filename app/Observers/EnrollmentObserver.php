<?php

namespace App\Observers;

use App\Models\Enrollment;
use App\Services\CresciasNotifier;
use Illuminate\Support\Facades\Cache;

/**
 * The homepage "Most purchased" section depends on active enrolments.
 * Clear the cached section whenever a purchase is created or updated.
 */
class EnrollmentObserver
{
    public function created(Enrollment $enrollment): void
    {
        Cache::forget('home:most_purchased');

        // Confirmation is only for real, active access. The mailer queues
        // after the surrounding transaction commits.
        if ((bool) $enrollment->active) {
            CresciasNotifier::enrollmentConfirmed($enrollment);
        }
    }

    public function saved(Enrollment $enrollment): void
    {
        Cache::forget('home:most_purchased');
    }

    public function deleted(Enrollment $enrollment): void
    {
        Cache::forget('home:most_purchased');
    }
}
