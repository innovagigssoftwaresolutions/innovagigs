<?php

namespace App\Policies;

use App\Models\LessonCell;
use App\Models\User;
use App\Support\Entitlement;

class LessonCellPolicy
{
    public function before(User $user): ?bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return null;
    }

    /** Creating/editing/reordering/deleting cells = course ownership. */
    public function manage(User $user, LessonCell $cell): bool
    {
        $course = $cell->lesson?->module?->course;

        return $course !== null && Entitlement::isCourseOwner($user, $course);
    }
}
