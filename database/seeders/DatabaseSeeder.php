<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database with fictional development content and placeholder photos.
     *
     * No user accounts are seeded: administrators are created with `php artisan app:create-admin`.
     */
    public function run(): void
    {
        $this->call([
            DemoContentSeeder::class,
            DemoPhotoSeeder::class,
        ]);
    }
}
