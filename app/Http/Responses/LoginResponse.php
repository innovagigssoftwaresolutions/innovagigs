<?php

namespace App\Http\Responses;

use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;

class LoginResponse implements LoginResponseContract
{
    public function toResponse($request)
    {
        // Return buyers to the exact checkout they started (set by the Buy flow).
        $next = $request->session()->pull('checkout_after_auth');

        return $next
            ? redirect()->to($next)
            : redirect()->intended(config('fortify.home', '/dashboard'));
    }
}
