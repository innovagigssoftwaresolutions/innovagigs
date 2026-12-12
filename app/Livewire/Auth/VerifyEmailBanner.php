<?php

namespace App\Livewire\Auth;

use Livewire\Component;

/**
 * Persistent, dismissible-free email verification notice shown on every
 * signed-in dashboard. It is intentionally not a modal: unverified users can
 * still browse their dashboard, but teaching/publishing actions stay blocked
 * until the address is confirmed.
 */
class VerifyEmailBanner extends Component
{
    public string $feedback = '';

    public function resend(): void
    {
        $user = auth()->user();

        if (! $user || $user->hasVerifiedEmail()) {
            return;
        }

        $user->sendEmailVerificationNotification();

        $this->feedback = 'verification-link-sent';
    }

    /**
     * Called by wire:poll. Livewire re-renders the component, so once the
     * address is verified in another tab the notice disappears automatically.
     */
    public function check(): void
    {
        //
    }

    public function render()
    {
        return view('livewire.auth.verify-email-banner');
    }
}
