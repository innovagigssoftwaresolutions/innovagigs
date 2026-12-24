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

    /**
     * Public catalog + detail pages. Suspended courses are never viewable
     * outside administration. Private/draft courses remain visible to their
     * owner and to learners holding an active enrolment (who may need the
     * detail page to leave a review).
     */
    public function view(?User $user, Course $course): bool
    {
        if ($course->isVisible()) {
            return true;
        }

        if ($user === null || $course->isSuspended()) {
            return false;
        }

        if (Entitlement::isCourseOwner($user, $course)) {
            return true;
        }

        return Entitlement::hasActiveEnrollment($user, $course->id);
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

    /**
     * Free preview: anyone (including guests) may open one of the first
     * CoursePreview::FREE_LESSONS published lessons of a visible course.
     * This never grants access to any other lesson or to downloads.
     */
    public function previewLesson(?User $user, Course $course, \App\Models\Lesson $lesson): bool
    {
        if ($user?->isSuspended()) {
            return false;
        }

        return \App\Support\CoursePreview::isPreviewable($course, $lesson);
    }

    /** Learning access = real entitlement, never mere login. */
    public function learn(User $user, Course $course): bool
    {
        return Entitlement::canLearn($user, $course);
    }
}
