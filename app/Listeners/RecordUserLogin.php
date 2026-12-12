<?php

namespace App\Listeners;

use App\Models\User;
use App\Services\CresciasNotifier;
use Illuminate\Auth\Events\Login;

/**
 * Keeps a lightweight sign-in audit trail and alerts a returning user when
 * their account is used from a new IP address.
 */
class RecordUserLogin
{
    public function handle(Login $event): void
    {
        $user = $event->user;

        if (! $user instanceof User) {
            return;
        }

        $ip = request()->ip();
        $previousIp = $user->last_login_ip;
        $hadSignedInBefore = $user->last_login_at !== null;

        $user->forceFill([
            'last_login_at' => now(),
            'last_login_ip' => $ip,
        ])->saveQuietly();

        // Never email on the very first sign-in (the welcome email covers it),
        // and never twice for the same address.
        if ($hadSignedInBefore && $previousIp !== null && $previousIp !== $ip) {
            CresciasNotifier::loginAlert($user, $ip);
        }
    }
}
