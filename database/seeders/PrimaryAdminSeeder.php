<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Creates the protected primary administrator from environment variables.
 *
 * Idempotent: safe to run repeatedly. Never overwrites, demotes, or
 * deletes an existing primary admin. Never logs or prints secrets.
 *
 * Required env (see .env.example): ADMIN_NAME, ADMIN_EMAIL, ADMIN_PASSWORD.
 */
class PrimaryAdminSeeder extends Seeder
{
    public function run(): void
    {
        // An existing primary admin always wins — seeding must never
        // replace credentials or create a second primary account.
        $existing = User::where('is_primary_admin', true)->first();

        if ($existing) {
            $this->command?->info('Primary admin already exists ('.$existing->email.'). Skipping.');
            return;
        }

        $name = trim((string) config('app.admin_name', 'Primary Admin'));
        $email = strtolower(trim((string) config('app.admin_email', '')));
        $password = (string) config('app.admin_password', '');

        if ($email === '' || $password === '') {
            $this->command?->warn('ADMIN_EMAIL/ADMIN_PASSWORD not set — skipping primary admin creation.');

            return;
        }

        if ($name === '') {
            $name = 'Primary Admin';
        }

        // Reuse an existing account with the same email (e.g. created via
        // registration) by promoting it — never duplicate the email.
        $user = User::where('email', $email)->first();

        if ($user) {
            $user->forceFill([
                'name' => $name,
                'role' => 'admin',
                'is_primary_admin' => true,
                'must_change_password' => true,
                'suspended_at' => null,
                'suspension_reason' => null,
            ])->save();

            $this->command?->info('Existing account promoted to primary admin ('.$email.').');
            return;
        }

        User::create([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make($password),
            'role' => 'admin',
            'is_primary_admin' => true,
            'must_change_password' => true,
            'email_verified_at' => now(),
        ]);

        $this->command?->info('Primary admin created ('.$email.'). Sign in and change the password.');
    }
}
