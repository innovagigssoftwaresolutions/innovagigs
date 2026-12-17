<?php

namespace App\Http\Responses;

use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;

class LoginResponse implements LoginResponseContract
{
    public function toResponse($request)
    {
        // Return buyers to the exact checkout they started (set by the Buy flow).
        $next = $request->session()->pull('checkout_after_auth');

        $safeNext = is_string($next)
            && str_starts_with($next, '/checkout/')
            && parse_url($next, PHP_URL_HOST) === null
                ? $next
                : null;

        return $safeNext
            ? redirect()->to($safeNext)
            : redirect()->intended(config('fortify.home', '/dashboard'));
    }
}
