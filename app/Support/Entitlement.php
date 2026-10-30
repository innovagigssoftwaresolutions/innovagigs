<?php

namespace App\Support;

use App\Models\Course;
use App\Models\User;

/**
 * Payment-ready entitlement boundary.
 *
 * INVARIANT: "logged in" never implies "may learn". Learning access flows
 * exclusively through canLearn(), which verifies a real entitlement:
 *
 *   User → Enrollment (active, this course) → may learn
 *          (+ owner-creator and admin bypasses, never the browser)
 *
 * When the payment provider lands, its ONLY job is to create/update the
 * Enrollment row server-side (verified webhook → active=true, price_paid =
 * server-computed). Every read path below then works unchanged — no
 * Checkout/LessonPlayer logic needs to trust client-submitted prices,
 * course IDs, user IDs, or "paid" flags.
 */
class Entitlement
{
    /**
     * Active enrollment check. Single source of truth for "user paid for /
     * was granted this course". Suspended courses grant nothing, even with
     * a row present ( refunds/suspensions set active=false or suspend the
     * course — both deny here).
     */
    public static function hasActiveEnrollment(User $user, int $courseId): bool
    {
        return $user->enrollments()
            ->where('course_id', $courseId)
            ->where('active', true)
            ->exists();
    }

    /**
     * May this user open learning content (lessons, cells, quizzes,
     * attachments) for this course?
     */
    public static function canLearn(?User $user, Course $course): bool
    {
        if (! $user || $user->isSuspended()) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        if (self::isCourseOwner($user, $course)) {
            return true;
        }

        if ($course->isSuspended()) {
            return false;
        }

        return self::hasActiveEnrollment($user, $course->id);
    }

    /**
     * Server-side price. The payment flow must call this — never accept an
     * amount from the request, route, Livewire property, or JS.
     */
    public static function priceFor(Course $course): float
    {
        return (float) ($course->price ?? 0);
    }

    /**
     * Does this user own this course through their creator profile?
     * Centralizes the email→user_id dual-link resolution in one place.
     */
    public static function isCourseOwner(User $user, Course $course): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        $profileId = \App\Models\Creators::where('email', $user->email)->value('id')
            ?? \App\Models\Creators::where('user_id', $user->id)->value('id');

        return $profileId !== null && (int) $course->creator_id === (int) $profileId;
    }
}
