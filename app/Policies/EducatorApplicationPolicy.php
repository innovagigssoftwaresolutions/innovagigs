<?php

namespace App\Policies;

use App\Models\EducatorApplication;
use App\Models\User;

class EducatorApplicationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function view(User $user, EducatorApplication $application): bool
    {
        return $user->isAdmin();
    }

    public function approve(User $user, EducatorApplication $application): bool
    {
        return $user->isAdmin() && $application->isPending();
    }

    public function reject(User $user, EducatorApplication $application): bool
    {
        return $user->isAdmin() && $application->isPending();
    }
}
