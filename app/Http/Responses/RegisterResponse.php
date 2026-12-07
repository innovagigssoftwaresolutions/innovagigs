<?php

namespace App\Http\Responses;

use Laravel\Fortify\Contracts\RegisterResponse as RegisterResponseContract;

class RegisterResponse implements RegisterResponseContract
{
    public function toResponse($request)
    {
        // New buyers return to the exact checkout they started (set by the Buy flow).
        $next = $request->session()->pull('checkout_after_auth');

        return $next
            ? redirect()->to($next)
            : redirect()->intended(config('fortify.home', '/dashboard'));
    }
}
