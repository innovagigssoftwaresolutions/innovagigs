<?php

namespace App\Policies;

use App\Models\LessonProgress;
use App\Models\User;

/** Progress rows are strictly per-user. user_id always comes from Auth. */
class LessonProgressPolicy
{
    public function view(User $user, LessonProgress $progress): bool
    {
        return $user->isAdmin()
            || (int) $progress->user_id === (int) $user->id;
    }

    public function update(User $user, LessonProgress $progress): bool
    {
        return (int) $progress->user_id === (int) $user->id;
    }
}
