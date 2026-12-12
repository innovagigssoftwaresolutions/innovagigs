<?php

namespace App\Listeners;

use App\Models\User;
use App\Services\CresciasNotifier;
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\Cache;

/**
 * Keeps a lightweight sign-in audit trail and emails a notification for every
 * successful sign-in (students, educators and administrators).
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

        $user->forceFill([
            'last_login_at' => now(),
            'last_login_ip' => $ip,
        ])->saveQuietly();

        // A login event must produce exactly one notification. The cache guard
        // also protects against a guard/Event double-dispatch within the same
        // request. Keyed by the real session when available, otherwise by the
        // request fingerprint and minute.
        $sessionId = request()->hasSession() ? request()->session()->getId() : 'no-session';
        $dedupeKey = 'login-alert:'.sha1(implode('|', [
            (string) $user->getKey(),
            (string) $sessionId,
            (string) $ip,
            (string) request()->userAgent(),
            now()->format('Y-m-d H:i'),
        ]));

        if (! Cache::add($dedupeKey, true, 60)) {
            return;
        }

        CresciasNotifier::loginAlert($user, $ip);
    }
}
