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

    /** A linked creator row belongs only to its linked user; email is legacy-only. */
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
        if ($creator->user_id !== null) {
            return (int) $creator->user_id === (int) $user->id;
        }

        return strcasecmp((string) $creator->email, (string) $user->email) === 0;
    }
}
