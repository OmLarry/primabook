<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use App\Models\Role;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $rows = [
            [
                'id' => (string) Str::uuid(),
                'code' => 'admin',
                'name' => 'Admin',
                'is_signup_visible' => false,
            ],
            [
                'id' => (string) Str::uuid(),
                'code' => 'resepsionis',
                'name' => 'Resepsionis',
                'is_signup_visible' => false,
            ],
            [
                'id' => (string) Str::uuid(),
                'code' => 'user',
                'name' => 'User',
                'is_signup_visible' => true,
            ],
        ];

        Role::upsert(
            $rows,
            ['code'],               // unique by code
            ['name', 'is_signup_visible', 'updated_at'] // columns to update
        );
    }
}
