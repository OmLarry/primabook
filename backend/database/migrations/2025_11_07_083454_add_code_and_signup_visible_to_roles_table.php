<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('roles', function (Blueprint $table) {
            // tambahkan jika belum ada
            if (!Schema::hasColumn('roles', 'code')) {
                $table->string('code')->nullable()->unique()->after('name');
            }
            if (!Schema::hasColumn('roles', 'is_signup_visible')) {
                $table->boolean('is_signup_visible')->default(false)->after('code');
            }
        });
    }

    public function down(): void
    {
        Schema::table('roles', function (Blueprint $table) {
            if (Schema::hasColumn('roles', 'is_signup_visible')) {
                $table->dropColumn('is_signup_visible');
            }
            if (Schema::hasColumn('roles', 'code')) {
                $table->dropUnique(['code']); // jaga-jaga kalau driver butuh drop index dulu
                $table->dropColumn('code');
            }
        });
    }
};
