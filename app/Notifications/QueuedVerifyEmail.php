<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\VerifyEmail;

/**
 * Branded email-verification notification.
 *
 * This notification is intentionally delivered synchronously so a student or
 * educator receives the verification link as soon as registration (or admin
 * approval) succeeds, even when the database queue is only drained by a
 * five-minute cron job.
 *
 * The historical class name is retained so notifications that were queued
 * before this change can still be unserialized and delivered after deployment.
 * The branded mail body is registered with VerifyEmail::toMailUsing() in
 * AppServiceProvider.
 */
class QueuedVerifyEmail extends VerifyEmail
{
    //
}
