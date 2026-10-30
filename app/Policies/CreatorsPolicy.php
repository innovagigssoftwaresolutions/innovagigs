<?php

namespace App\Policies;

use App\Models\Creators;
use App\Models\User;

class CreatorsPolicy
{
    public function before(User $user): ?bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return null;
    }

    /** A creator row belongs to the user linked by user_id or email. */
    public function view(User $user, Creators $creator): bool
    {
        return $this->owns($user, $creator);
    }

    public function update(User $user, Creators $creator): bool
    {
        return $this->owns($user, $creator);
    }

    private function owns(User $user, Creators $creator): bool
    {
        if ($creator->user_id !== null && (int) $creator->user_id === (int) $user->id) {
            return true;
        }

        return strcasecmp((string) $creator->email, (string) $user->email) === 0;
    }
}
