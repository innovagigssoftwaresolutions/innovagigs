<?php

namespace App\Http\Responses;

use Laravel\Fortify\Contracts\RegisterResponse as RegisterResponseContract;

class RegisterResponse implements RegisterResponseContract
{
    public function toResponse($request)
    {
        // New buyers return to the exact checkout they started (set by the Buy flow).
        $next = $request->session()->pull('checkout_after_auth');
        $safeNext = is_string($next)
            && str_starts_with($next, '/checkout/')
            && parse_url($next, PHP_URL_HOST) === null
                ? $next
                : null;

        $response = $safeNext
            ? redirect()->to($safeNext)
            : redirect()->intended(config('fortify.home', '/dashboard'));

        // The dashboard banner must not claim a verification link was sent
        // when the synchronous delivery failed.
        if ($request->attributes->get('crescias.mail_failed') === 'verification') {
            $response->with('verification_mail_failed', true);
        }

        return $response;
    }
}
