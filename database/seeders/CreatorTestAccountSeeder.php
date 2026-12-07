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
    public const PASSWORD = 'CresciasLocalTest!2026';

    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new \RuntimeException('CreatorTestAccountSeeder is only allowed in local or testing environments.');
        }

        $user = User::where('email', self::EMAIL)->first();

        if ($user && $user->role !== 'creator') {
            throw new \RuntimeException('The reserved creator test email already belongs to a non-creator account. No account was changed.');
        }

        if (! $user) {
            $user = User::create([
                'name' => 'Test Creator',
                'email' => self::EMAIL,
                'password' => Hash::make(self::PASSWORD),
                'role' => 'creator',
            ]);
            $user->forceFill(['email_verified_at' => now()])->save();
        }

        $creator = Creators::where('email', $user->email)->first();
        if ($creator && $creator->user_id && (int) $creator->user_id !== (int) $user->id) {
            throw new \RuntimeException('The reserved creator profile is linked to a different account. No account was changed.');
        }

        if (! $creator) {
            Creators::create([
                'user_id' => $user->id,
                'email' => $user->email,
                'name' => $user->name,
                'phone' => '+234 801 234 5678',
                'bio' => 'Crescias local video testing educator account.',
                'balance' => 0,
            ]);
        }

        EducatorApplication::firstOrCreate(
            ['email' => $user->email, 'status' => EducatorApplication::STATUS_APPROVED],
            [
                'name' => $user->name,
                'phone' => '+234 801 234 5678',
                'user_id' => $user->id,
                'decided_at' => now(),
            ]
        );

        $this->command?->info('Local test creator is ready: ' . self::EMAIL . '. Existing credentials are never reset.');
    }
}
