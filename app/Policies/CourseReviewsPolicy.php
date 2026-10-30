<?php

namespace App\Policies;

use App\Models\Course;
use App\Models\CourseReviews;
use App\Models\User;
use App\Support\Entitlement;

class CourseReviewsPolicy
{
    public function before(User $user): ?bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return null;
    }

    public function view(?User $user, CourseReviews $review): bool
    {
        return $review->hidden_at === null;
    }

    /** Only learners holding an ACTIVE enrollment for this course. */
    public function create(User $user, Course $course): bool
    {
        if ($user->isSuspended() || $course->isSuspended()) {
            return false;
        }

        return Entitlement::hasActiveEnrollment($user, $course->id);
    }

    /** Authors edit their own review; moderation is admin-only. */
    public function update(User $user, CourseReviews $review): bool
    {
        return (int) $review->user_id === (int) $user->id;
    }

    public function moderate(User $user, CourseReviews $review): bool
    {
        return false; // admins bypass via before(); creators never moderate.
    }
}
