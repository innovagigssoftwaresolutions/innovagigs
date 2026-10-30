<?php

namespace Database\Seeders;

use App\Models\Creators;
use App\Models\EducatorApplication;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class CreatorTestAccountSeeder extends Seeder
{
    public const EMAIL = 'creator.test@innovagigs.test';

    public function run(): void
    {
        $user = User::firstOrCreate(
            ['email' => self::EMAIL],
            [
                'name' => 'Test Creator',
                'password' => Hash::make('password'),
                'role' => 'creator',
                'email_verified_at' => now(),
            ]
        );

        // Ensure the role even if the user already existed as a learner.
        if ($user->role !== 'creator') {
            $user->forceFill(['role' => 'creator'])->save();
        }

        Creators::firstOrCreate(
            ['email' => $user->email],
            [
                'user_id' => $user->id,
                'name' => $user->name,
                'phone' => '+234 801 234 5678',
                'bio' => 'Innovagigs test educator account.',
                'balance' => 0,
            ]
        );

        // Record the matching approved application for audit trail purposes.
        EducatorApplication::firstOrCreate(
            ['email' => $user->email, 'status' => EducatorApplication::STATUS_APPROVED],
            [
                'name' => $user->name,
                'phone' => '+234 801 234 5678',
                'user_id' => $user->id,
                'decided_at' => now(),
            ]
        );

        $this->command?->info('Test creator ready: ' . self::EMAIL . ' (demo only, never seed in production).');
    }
}
