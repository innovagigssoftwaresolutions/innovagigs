<?php

namespace App\Livewire\Creator\Actions;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;

class Logout
{
    /**
     * Log the creator out and return them to the creator login screen.
     * Uses the shared web guard — only the destination is creator-specific.
     */
    public function __invoke()
    {
        Auth::guard('web')->logout();

        Session::invalidate();
        Session::regenerateToken();

        return redirect()->route('creator.login');
    }
}
