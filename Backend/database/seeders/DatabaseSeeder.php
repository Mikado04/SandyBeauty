<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();

        User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);

        User::factory()
        ->create([
            'name' => 'Sandy Beauty',
            'email' => 'admin@sandybeauty.local',
        ])
        ->forceFill(['role' => UserRole::Admin])
        ->save();

        $this->call(CatalogSeeder::class);
    }
}
