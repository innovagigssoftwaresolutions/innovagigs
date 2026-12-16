<?php

namespace App\Http\Responses;

use Illuminate\Http\JsonResponse;
use Laravel\Fortify\Contracts\SuccessfulPasswordResetLinkRequestResponse as SuccessfulPasswordResetLinkRequestResponseContract;

/**
 * Password reset mail is delivered synchronously so members are not left
 * waiting for the queue cron. If the mail transport rejects the message we
 * must show an error instead of Fortify's default "link sent" confirmation.
 */
class SuccessfulPasswordResetLinkRequestResponse implements SuccessfulPasswordResetLinkRequestResponseContract
{
    public function __construct(protected string $status) {}

    public function toResponse($request)
    {
        if ($request->attributes->get('crescias.mail_failed') === 'password-reset') {
            $message = 'We could not send the password reset email right now. Please try again in a moment.';

            return $request->wantsJson()
                ? new JsonResponse(['message' => $message], 503)
                : back()->withInput($request->only('email'))->withErrors(['email' => $message]);
        }

        return $request->wantsJson()
            ? new JsonResponse(['message' => trans($this->status)], 200)
            : back()->with('status', trans($this->status));
    }
}
