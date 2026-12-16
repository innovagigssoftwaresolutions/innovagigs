<?php

namespace App\Livewire\Admin\Administrators;

use App\Mail\AdminInvitation;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Livewire\Component;

class Create extends Component
{
    public string $name = '';
    public string $email = '';
    public string $phone = '';

    public function save()
    {
        // Only admins may create administrators (UserPolicy::viewAny).
        \Illuminate\Support\Facades\Gate::authorize('viewAny', \App\Models\User::class);

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['required', 'string', 'max:30'],
        ]);

        // Generated once, emailed once, never stored or logged — only the hash persists.
        $temporaryPassword = Str::random(12);

        $admin = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'],
            'password' => Hash::make($temporaryPassword),
            'role' => 'admin',
            'must_change_password' => true,
        ]);

        // Verification is a critical account email: send it immediately so a
        // new administrator can confirm the address before entering the admin
        // workspace. Failures are caught and logged inside User.
        $admin->sendEmailVerificationNotification();

        try {
            // Queued (ShouldQueue): admin creation must not block on SMTP.
            Mail::to($admin->email)->queue((new AdminInvitation(
                adminName: $admin->name,
                adminEmail: $admin->email,
                loginUrl: route('admin.login'),
                temporaryPassword: $temporaryPassword,
            ))->afterCommit());

            return redirect()->route('admin.administrators.index')
                ->with('status', 'Admin created. Login credentials were emailed to '.$admin->email.'.');
        } catch (\Throwable $e) {
            report($e);

            return redirect()->route('admin.administrators.index')
                ->with('status', 'Admin created, but the credentials email could not be sent. Please share the login URL manually and reset their password.');
        }
    }

    public function render()
    {
        return view('livewire.admin.administrators.create')
            ->layout('components.layouts.admin', ['title' => 'Create Admin']);
    }
}
