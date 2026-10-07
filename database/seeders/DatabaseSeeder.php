<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        // Admin accounts are intentionally never seeded. Create one explicitly
        // with `php artisan admin:create` so no shared default credentials exist.
    }
}
