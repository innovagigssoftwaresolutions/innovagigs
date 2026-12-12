<?php

namespace App\Livewire\Auth;

use Illuminate\Support\Facades\RateLimiter;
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

        // Fortify's route throttle protects POSTs; this guard protects the
        // dashboard button as well (three requests per minute per account).
        $throttleKey = 'verification-resend:'.$user->getKey();

        if (RateLimiter::tooManyAttempts($throttleKey, 3)) {
            $this->feedback = 'too-many-requests';

            return;
        }

        RateLimiter::hit($throttleKey, 60);

        // Clear any flag left by an earlier action in this request.
        request()->attributes->remove('crescias.mail_failed');

        $user->sendEmailVerificationNotification();

        // Never claim the link was sent when the transport rejected it.
        $this->feedback = request()->attributes->get('crescias.mail_failed') === 'verification'
            ? 'verification-link-failed'
            : 'verification-link-sent';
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
