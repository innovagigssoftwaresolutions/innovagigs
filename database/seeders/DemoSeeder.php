<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * DEMO seeder — local/test data only. NEVER runs in production by default.
 *
 * Explicit opt-in: php artisan db:seed --class=DemoSeeder
 *
 * Contents: test creator account + sample Web Development 2 course with
 * modules/lessons/quizzes and a sample enrollment. All seeders are
 * idempotent (firstOrCreate / exists-guards).
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new \RuntimeException('DemoSeeder is restricted to local or testing environments.');
        }

        $this->call([
            CreatorTestAccountSeeder::class,
            WebDev2TestCourseSeeder::class,
        ]);
    }
}
