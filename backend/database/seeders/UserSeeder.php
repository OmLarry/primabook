<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\User;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // Admin
        User::updateOrCreate(
            ['email' => 'admin@primabook.local'],
            [
                // JANGAN isi 'id' — biarkan auto-increment
                'name'     => 'Administrator',
                'email'    => 'admin@primabook.local',
                'phone'    => '081234567890',
                'password' => Hash::make('admin123'),
                // pastikan tipe kolom users.role_id mampu menampung UUID (CHAR(36) / VARCHAR(36))
                'role_id'  => '663b2bf5-b1ed-4c03-888f-82a5214f7b41',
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
                'role_id'  => '59ec8b5a-86f2-4e64-8b1f-554e07896fd4',
            ]
        );
    }
}
