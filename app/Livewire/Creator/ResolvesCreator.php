<?php

namespace App\Livewire\Creator;

use App\Models\Creators;

trait ResolvesCreator
{
    private ?Creators $resolvedCreator = null;

    /**
     * Resolve the creator profile for the signed-in user.
     * Prefers the canonical email link, then the user_id link,
     * creating a profile row only when neither exists.
     *
     * Memoized per Livewire request: render() can run multiple times
     * per update, and without this every render cost 1-3 queries.
     */
    public function creatorProfile(): Creators
    {
        if ($this->resolvedCreator) {
            return $this->resolvedCreator;
        }

        $user = auth()->user();

        $profile = Creators::where('email', $user->email)->first()
            ?? Creators::where('user_id', $user->id)->first();

        if ($profile) {
            // Backfill the user_id link (and phone gap) without touching anything else.
            if (! $profile->user_id) {
                $profile->forceFill(['user_id' => $user->id])->save();
            }

            return $this->resolvedCreator = $profile->fresh();
        }

        return $this->resolvedCreator = Creators::create([
            'user_id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
        ]);
    }
}
