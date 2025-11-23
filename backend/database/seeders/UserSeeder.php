<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\User;
use App\Models\Role;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // Pastikan role Admin ada (buat kalau belum)
        $adminRole = Role::firstOrCreate(
            ['code' => 'admin'],
            ['name' => 'Admin', 'is_signup_visible' => false]
        );

        // Pastikan role User/Customer ada (buat kalau belum)
        $userRole = Role::firstOrCreate(
            ['code' => 'user'],
            ['name' => 'User', 'is_signup_visible' => true]
        );

        // Admin
        User::updateOrCreate(
            ['email' => 'admin@primabook.local'],
            [
                'name'     => 'Administrator',
                'email'    => 'admin@primabook.local',
                'phone'    => '081234567890',
                'password' => Hash::make('admin123'),
                'role_id'  => $adminRole->id,
            ]
        );

        // User biasa
        User::updateOrCreate(
            ['email' => 'user@primabook.local'],
            [
                'name'     => 'User Umum',
                'email'    => 'user@primabook.local',
                'phone'    => '081987654321',
                'password' => Hash::make('user123'),
                'role_id'  => $userRole->id,
            ]
        );
    }
}
