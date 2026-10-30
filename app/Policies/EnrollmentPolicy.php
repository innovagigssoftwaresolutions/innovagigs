<?php

namespace App\Policies;

use App\Models\Enrollment;
use App\Models\User;
use App\Support\Entitlement;

/**
 * Purchases are money. No end-user may create/update their own enrollment
 * row — that path belongs exclusively to the future verified payment
 * webhook service. These policies therefore deny create/update for
 * everyone (including admins; use the service, not the dashboard).
 */
class EnrollmentPolicy
{
    public function before(User $user): ?bool
    {
        return null; // No blanket admin bypass: money rules stay explicit.
    }

    public function view(User $user, Enrollment $enrollment): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ((int) $enrollment->user_id === (int) $user->id) {
            return true;
        }

        // Owning creator may see purchases of their own courses (income,
        // purchase lists) — nothing else.
        return Entitlement::isCourseOwner($user, $enrollment->course);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Enrollment $enrollment): bool
    {
        return false;
    }
}
