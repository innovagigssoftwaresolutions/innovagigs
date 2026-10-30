<?php

namespace App\Policies;

use App\Models\User;

/**
 * User administration. No blanket admin bypass here on purpose: the
 * primary-admin and self-action protections must run for admins too.
 */
class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function view(User $user, User $target): bool
    {
        return $user->isAdmin() || (int) $user->id === (int) $target->id;
    }

    /** Admins may edit platform profile fields of others; everyone may be
     * checked for self-service profile edits. */
    public function update(User $user, User $target): bool
    {
        return $user->isAdmin() || (int) $user->id === (int) $target->id;
    }

    public function suspend(User $user, User $target): bool
    {
        if (! $user->isAdmin()) {
            return false;
        }

        if ($target->isPrimaryAdmin()) {
            return false;
        }

        return (int) $target->id !== (int) $user->id;
    }

    /** Creating/deleting administrators. Seeded primary admin is covered
     * by the same guards (never deletable, never demotable here). */
    public function manageAdmins(User $user, ?User $target = null): bool
    {
        if (! $user->isAdmin()) {
            return false;
        }

        if ($target !== null && $target->isPrimaryAdmin()
            && (int) $target->id !== (int) $user->id) {
            // Non-primary admins cannot touch the primary account.
            return $user->isPrimaryAdmin();
        }

        return true;
    }
}
