<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * PRODUCTION seeder — the clean default.
 *
 * Seeds ONLY the minimum data the platform needs to operate:
 *   - primary administrator (PrimaryAdminSeeder, env-driven, idempotent)
 *
 * No fake students, courses, purchases, or reviews. Ever.
 * For local testing content, run: php artisan db:seed --class=DemoSeeder
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            PrimaryAdminSeeder::class,
        ]);
    }
}
