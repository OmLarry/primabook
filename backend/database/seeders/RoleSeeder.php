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
            ['id'=>Str::uuid(),'name'=>'Admin','is_signup_visible'=>false],
            ['id'=>Str::uuid(),'name'=>'Resepsionis','is_signup_visible'=>false],
            ['id'=>Str::uuid(),'name'=>'User','is_signup_visible'=>true],
        ];
        Role::upsert($rows, ['name'], ['is_signup_visible']);
    }
}
