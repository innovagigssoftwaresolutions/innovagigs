<?php

namespace App\Policies;

use App\Models\Course;
use App\Models\User;
use App\Support\Entitlement;

/**
 * Course authorization. Ownership = creator profile linked by email or
 * user_id (see Entitlement::isCourseOwner). Admins bypass via before().
 */
class CoursePolicy
{
    public function before(User $user): ?bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return null;
    }

    /** Public catalog + detail pages. Suspended/draft = owner only. */
    public function view(?User $user, Course $course): bool
    {
        if ($course->isVisible()) {
            return true;
        }

        return $user !== null && Entitlement::isCourseOwner($user, $course);
    }

    /** Entering the creator builder / editing basics. */
    public function update(User $user, Course $course): bool
    {
        return Entitlement::isCourseOwner($user, $course);
    }

    /** Modules, lessons, cells, quizzes under this course. */
    public function manageContent(User $user, Course $course): bool
    {
        return Entitlement::isCourseOwner($user, $course);
    }

    /** Creating a course requires an educator account (admins bypass). */
    public function create(User $user): bool
    {
        return $user->isCreator();
    }

    /** Checkout entry: visible courses only. Enrollment state is handled
     * by the Checkout component (redirect if already owned), never here. */
    public function purchase(User $user, Course $course): bool
    {
        return $course->isVisible() && ! $user->isSuspended();
    }

    /** Learning access = real entitlement, never mere login. */
    public function learn(User $user, Course $course): bool
    {
        return Entitlement::canLearn($user, $course);
    }
}
