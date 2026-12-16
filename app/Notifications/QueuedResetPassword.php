<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\ResetPassword;

/**
 * Branded password-reset notification.
 *
 * Password resets are one of the most time-sensitive account emails, so this
 * notification is delivered synchronously instead of waiting for the queue
 * worker. The reset token is still generated and validated by Laravel's
 * standard password broker.
 *
 * The historical class name is retained so notifications that were queued
 * before this change can still be unserialized and delivered after deployment.
 * The branded mail body is registered with ResetPassword::toMailUsing() in
 * AppServiceProvider.
 */
class QueuedResetPassword extends ResetPassword
{
    //
}
