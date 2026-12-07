<?php

namespace App\Livewire\Creator\Auth;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Livewire\Component;

class CreatorLogin extends Component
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

        $key = Str::transliterate(Str::lower($this->email) . '|' . request()->ip());

        if (RateLimiter::tooManyAttempts('creator-login:' . $key, 5)) {
            $this->addError('email', 'Too many attempts. Please try again later.');
            return null;
        }

        if (! Auth::attempt(['email' => $this->email, 'password' => $this->password], $this->remember)) {
            RateLimiter::hit('creator-login:' . $key);
            $this->addError('email', 'These credentials do not match our records.');
            return null;
        }

        RateLimiter::clear('creator-login:' . $key);

        if (request()->hasSession()) {
            request()->session()->regenerate();
        }

        $user = Auth::user();

        if (! $user->isCreator()) {
            Auth::logout();

            if (request()->hasSession()) {
                request()->session()->invalidate();
                request()->session()->regenerateToken();
            }

            $this->addError('email', 'This account is not an approved educator account.');
            return null;
        }

        // Testing-phase temporary credentials must be replaced on first login,
        // inside the Creator workspace.
        if ($user->must_change_password) {
            return redirect()->route('creator.security')
                ->with('status', 'You signed in with a temporary password. Please set a new password to continue.');
        }

        return redirect()->intended(route('creator.dashboard'));
    }

    public function render()
    {
        return view('livewire.creator.auth.login');
    }
}
