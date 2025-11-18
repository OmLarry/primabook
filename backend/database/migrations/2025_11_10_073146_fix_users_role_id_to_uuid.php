<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        // Matikan dulu FK checks biar tidak rewel saat drop/alter
        DB::statement('SET FOREIGN_KEY_CHECKS=0');

        // 1) Jika kolom role_id sudah ada: lepas FK/Index-nya (kalau ada), lalu drop kolom
        if (Schema::hasColumn('users', 'role_id')) {
            // --- Drop FOREIGN KEY kalau ada ---
            $fks = DB::select("
                SELECT CONSTRAINT_NAME
                FROM information_schema.KEY_COLUMN_USAGE
                WHERE TABLE_SCHEMA = DATABASE()
                  AND TABLE_NAME = 'users'
                  AND COLUMN_NAME = 'role_id'
                  AND REFERENCED_TABLE_NAME IS NOT NULL
            ");
            foreach ($fks as $fk) {
                $name = $fk->CONSTRAINT_NAME;
                DB::statement("ALTER TABLE `users` DROP FOREIGN KEY `{$name}`");
            }

            // --- Drop INDEX kalau ada ---
            $idxs = DB::select("
                SELECT DISTINCT INDEX_NAME
                FROM information_schema.STATISTICS
                WHERE TABLE_SCHEMA = DATABASE()
                  AND TABLE_NAME = 'users'
                  AND COLUMN_NAME = 'role_id'
                  AND INDEX_NAME <> 'PRIMARY'
            ");
            foreach ($idxs as $idx) {
                $name = $idx->INDEX_NAME;
                DB::statement("ALTER TABLE `users` DROP INDEX `{$name}`");
            }

            // --- Drop kolom lama ---
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('role_id');
            });
        }

        // 2) Tambahkan ulang role_id sebagai UUID + FK ke roles.id
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'role_id')) {
                $table->uuid('role_id')->nullable()->after('password');
            }
        });

        Schema::table('users', function (Blueprint $table) {
            // Tambahkan FK (ON DELETE SET NULL)
            $table->foreign('role_id')
                  ->references('id')
                  ->on('roles')
                  ->nullOnDelete();
        });

        // Nyalakan kembali FK checks
        DB::statement('SET FOREIGN_KEY_CHECKS=1');
    }

    public function down(): void
    {
        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        if (Schema::hasColumn('users', 'role_id')) {
            try { 
                // cari dan drop FK bila ada
                $fks = DB::select("
                    SELECT CONSTRAINT_NAME
                    FROM information_schema.KEY_COLUMN_USAGE
                    WHERE TABLE_SCHEMA = DATABASE()
                      AND TABLE_NAME = 'users'
                      AND COLUMN_NAME = 'role_id'
                      AND REFERENCED_TABLE_NAME IS NOT NULL
                ");
                foreach ($fks as $fk) {
                    $name = $fk->CONSTRAINT_NAME;
                    DB::statement("ALTER TABLE `users` DROP FOREIGN KEY `{$name}`");
                }
            } catch (\Throwable $e) {}

            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('role_id');
            });
        }
        DB::statement('SET FOREIGN_KEY_CHECKS=1');
    }
};
