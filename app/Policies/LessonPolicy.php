<?php

namespace App\Policies;

use App\Models\Lesson;
use App\Models\User;
use App\Support\Entitlement;

class LessonPolicy
{
    public function before(User $user): ?bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return null;
    }

    /** Opening a lesson for learning requires entitlement. */
    public function view(User $user, Lesson $lesson): bool
    {
        $course = $lesson->module?->course;

        if ($course === null) {
            return false;
        }

        return Entitlement::canLearn($user, $course);
    }

    /** Builder edits require course ownership. */
    public function update(User $user, Lesson $lesson): bool
    {
        $course = $lesson->module?->course;

        return $course !== null && Entitlement::isCourseOwner($user, $course);
    }
}
