<?php

namespace App\Livewire\Admin\Auth;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Livewire\Component;

class AdminLogin extends Component
{
    public string $email = '';
    public string $password = '';
    public bool $remember = false;

    public function login(): mixed
    {
        $this->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        $key = Str::transliterate(Str::lower($this->email).'|'.request()->ip());

        if (RateLimiter::tooManyAttempts('admin-login:'.$key, 5)) {
            $this->addError('email', 'Too many attempts. Please try again later.');

            return null;
        }

        if (! Auth::attempt(['email' => $this->email, 'password' => $this->password], $this->remember)) {
            RateLimiter::hit('admin-login:'.$key);
            $this->addError('email', 'These credentials do not match our records.');

            return null;
        }

        RateLimiter::clear('admin-login:'.$key);

        if (request()->hasSession()) {
            request()->session()->regenerate();
        }

        $user = Auth::user();

        if (! $user->isAdmin()) {
            Auth::logout();

            if (request()->hasSession()) {
                request()->session()->invalidate();
                request()->session()->regenerateToken();
            }

            $this->addError('email', 'This account does not have administrator access.');

            return null;
        }

        if (! $user->isPrimaryAdmin() && $user->suspended_at !== null) {
            Auth::logout();

            if (request()->hasSession()) {
                request()->session()->invalidate();
                request()->session()->regenerateToken();
            }

            $this->addError('email', 'Your admin account has been suspended. Please contact the primary administrator.');

            return null;
        }

        if ($user->must_change_password) {
            return redirect()->route('admin.profile')
                ->with('status', 'You signed in with a temporary password. Please set a new password to continue.');
        }

        return redirect()->intended(route('admin.dashboard'));
    }

    public function render()
    {
        return view('livewire.admin.auth.login');
    }
}
