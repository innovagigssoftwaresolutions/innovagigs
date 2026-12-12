<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Laravel's standard reset-token notification, delivered through the queue.
 * The reset token and account context survive serialization; the branded mail
 * body is registered with ResetPassword::toMailUsing() in AppServiceProvider.
 */
class QueuedResetPassword extends ResetPassword implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $backoff = 60;
}
