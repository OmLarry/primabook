<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Contoh seeder default bawaan Laravel
        // User::factory(10)->create();

        // User::factory()->create([
        //     'name' => 'Test User',
        //     'email' => 'test@example.com',
        // ]);

        // 🔹 Tambahkan pemanggilan seeder RoleSeeder di sini:
        $this->call([
            RoleSeeder::class,
            PermissionSeeder::class,
            DemoContentSeeder::class,
            UserSeeder::class,
            // PermissionBootstrapSeeder::class,
        ]);
    }
}
