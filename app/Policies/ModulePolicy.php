<?php

namespace App\Policies;

use App\Models\Module;
use App\Models\User;
use App\Support\Entitlement;

class ModulePolicy
{
    public function before(User $user): ?bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return null;
    }

    public function view(?User $user, Module $module): bool
    {
        $course = $module->course;

        if ($course && $course->isVisible() && $module->published) {
            return true;
        }

        return $user !== null && $course !== null
            && Entitlement::isCourseOwner($user, $course);
    }

    public function update(User $user, Module $module): bool
    {
        return $module->course !== null
            && Entitlement::isCourseOwner($user, $module->course);
    }
}
