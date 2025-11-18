<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Role;
use App\Models\Permission;

class PermissionBootstrapSeeder extends Seeder
{
    public function run(): void
    {
        // Permission dasar
        $perms = [
            ['code' => 'view_dashboard', 'name' => 'View Dashboard'],
            ['code' => 'manage_users',   'name' => 'Manage Users'],
            ['code' => 'manage_roles',   'name' => 'Manage Roles'],
        ];

        foreach ($perms as $p) {
            Permission::firstOrCreate(['code' => $p['code']], ['name' => $p['name']]);
        }

        // Pastikan role Admin ada
        $admin = Role::firstOrCreate(
            ['code' => 'admin'],
            ['name' => 'Admin', 'is_signup_visible' => false]
        );

        // Tempel semua permission ke Admin
        $admin->permissions()->syncWithoutDetaching(
            Permission::pluck('id')->all()
        );
    }
}
