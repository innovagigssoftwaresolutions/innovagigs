<?php

namespace App\Livewire\Creator;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Livewire\Component;

class Security extends Component
{
    public string $current_password = '';
    public string $password = '';
    public string $password_confirmation = '';

    public function updatePassword(): mixed
    {
        $this->validate([
            'current_password' => ['required', 'string', 'current_password'],
            'password' => ['required', 'string', Password::defaults(), 'confirmed'],
        ]);

        Auth::user()->forceFill([
            'password' => Hash::make($this->password),
            'must_change_password' => false,
        ])->save();

        $this->reset('current_password', 'password', 'password_confirmation');

        return redirect()->route('creator.dashboard')
            ->with('status', 'Your password was updated. Welcome to your creator workspace.');
    }

    public function render()
    {
        return view('livewire.creator.security', [
            'mustChange' => (bool) auth()->user()->must_change_password,
        ])->layout('components.layouts.creator', ['title' => 'Creator Security']);
    }
}
