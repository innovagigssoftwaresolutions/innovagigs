<?php

namespace App\Observers;

use App\Models\User;
use App\Services\CresciasNotifier;

/**
 * Security notification for password changes made through any surface
 * (learner settings, creator/admin security, or a completed reset).
 */
class UserObserver
{
    public function updated(User $user): void
    {
        if (! $user->wasChanged('password')) {
            return;
        }

        // Temporary credentials are delivered by the approval/invitation
        // email itself; do not send a second "password changed" message.
        if ($user->must_change_password) {
            return;
        }

        CresciasNotifier::passwordChanged($user);
    }
}
