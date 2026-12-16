<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database with test accounts (only for local development).
     */
    public function run(): void
    {
        User::factory()->admin()->create([
            'name' => 'Test Beheerder',
            'email' => 'beheerder@example.com',
        ]);

        User::factory()->poster()->create([
            'name' => 'Test Poster',
            'email' => 'poster@example.com',
        ]);

        User::factory()->create([
            'name' => 'Test Gebruiker',
            'email' => 'gebruiker@example.com',
        ]);
    }
}
