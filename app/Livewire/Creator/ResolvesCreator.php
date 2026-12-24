<?php

namespace App\Livewire\Creator;

use App\Models\Creators;

trait ResolvesCreator
{
    private ?Creators $resolvedCreator = null;

    /**
     * Resolve the creator profile for the signed-in user.
     * Memoized per Livewire request because render() can run more than once.
     */
    public function creatorProfile(bool $fresh = false): Creators
    {
        $user = auth()->user();

        if (! $fresh && $this->resolvedCreator && (int) $this->resolvedCreator->user_id === (int) $user->id) {
            return $this->resolvedCreator;
        }

        $profile = Creators::where('user_id', $user->id)->first()
            ?? Creators::whereNull('user_id')->where('email', $user->email)->first();

        if ($profile) {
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

    public function forgetResolvedCreator(): void
    {
        $this->resolvedCreator = null;
    }
}
