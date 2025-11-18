<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Permission;
use App\Models\Role;

class PermissionSeeder extends Seeder
{
    public function run(): void
    {
        // ✅ Daftar semua permission standar
        $perms = [
            ['code' => 'view_dashboard',  'name' => 'Lihat Dashboard'],
            ['code' => 'manage_items',    'name' => 'Kelola Items'],
            ['code' => 'manage_options',  'name' => 'Kelola Options'],
            ['code' => 'manage_banners',  'name' => 'Kelola Banners'],
            ['code' => 'manage_posts',    'name' => 'Kelola Posts/News'],
            ['code' => 'manage_pages',    'name' => 'Kelola Pages'],
            ['code' => 'manage_roles',    'name' => 'Kelola Role & Permission'],
            ['code' => 'manage_users',    'name' => 'Kelola Users'],
            ['code' => 'manage_bookings', 'name' => 'Kelola Bookings'],
        ];

        // ✅ Upsert berdasarkan 'code' tanpa menyentuh kolom 'id'
        foreach ($perms as $p) {
            Permission::updateOrCreate(
                ['code' => $p['code']],
                ['name' => $p['name']]
            );
        }

        // ✅ Pastikan role Admin & Resepsionis sudah ada
        $admin = Role::firstOrCreate(['name' => 'Admin'], ['code' => 'admin', 'is_signup_visible' => false]);
        $resep = Role::firstOrCreate(['name' => 'Resepsionis'], ['code' => 'resepsionis', 'is_signup_visible' => false]);

        // ✅ Beri semua permission ke Admin
        if ($admin) {
            $admin->permissions()->syncWithoutDetaching(
                Permission::pluck('id')->all()
            );
        }

        // ✅ Beri subset permission ke Resepsionis
        if ($resep) {
            $subset = Permission::whereIn('code', [
                'view_dashboard',
                'manage_bookings',
            ])->pluck('id')->all();

            $resep->permissions()->syncWithoutDetaching($subset);
        }
    }
}
