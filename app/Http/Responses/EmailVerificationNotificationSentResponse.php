<?php

namespace App\Http\Responses;

use Illuminate\Http\JsonResponse;
use Laravel\Fortify\Contracts\EmailVerificationNotificationSentResponse as EmailVerificationNotificationSentResponseContract;
use Laravel\Fortify\Fortify;

/**
 * Fortify reports "verification link sent" as soon as the notification is
 * dispatched. Because verification mail is now synchronous, a transport
 * failure must be reported as a failure instead of the default success flash.
 */
class EmailVerificationNotificationSentResponse implements EmailVerificationNotificationSentResponseContract
{
    public function toResponse($request)
    {
        if ($request->attributes->get('crescias.mail_failed') === 'verification') {
            $message = 'We could not send the verification email right now. Please try again in a moment.';

            return $request->wantsJson()
                ? new JsonResponse(['message' => $message], 503)
                : back()->withErrors(['email' => $message]);
        }

        return $request->wantsJson()
            ? new JsonResponse('', 202)
            : back()->with('status', Fortify::VERIFICATION_LINK_SENT);
    }
}
