<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        if (app()->environment(['local', 'testing'])) {
            User::factory()->create([
                'name' => 'Admin Development',
                'email' => 'admin@example.com',
                'is_active' => true,
            ]);
        }
    }
}
