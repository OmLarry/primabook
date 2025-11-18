<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Tambah kolom ke items
        Schema::table('items', function (Blueprint $table) {
            if (!Schema::hasColumn('items', 'type')) {
                $table->enum('type', ['Indoor','Outdoor'])->default('Indoor')->after('name');
            }
            if (!Schema::hasColumn('items', 'capacity')) {
                $table->unsignedInteger('capacity')->nullable()->after('type');
            }
            if (!Schema::hasColumn('items', 'size_w')) {
                $table->decimal('size_w', 6, 2)->nullable()->after('capacity'); // meter
            }
            if (!Schema::hasColumn('items', 'size_h')) {
                $table->decimal('size_h', 6, 2)->nullable()->after('size_w');   // meter
            }
        });

        // Pastikan FK options.item_id → items.id ON DELETE CASCADE
        if (Schema::hasTable('options')) {
            Schema::table('options', function (Blueprint $table) {
                // drop dulu FK lama jika ada
                try { $table->dropForeign(['item_id']); } catch (\Throwable $e) {}
                $table->foreign('item_id')
                    ->references('id')->on('items')
                    ->onDelete('cascade');
            });
        }
    }

    public function down(): void
    {
        // Revert kolom baru
        Schema::table('items', function (Blueprint $table) {
            if (Schema::hasColumn('items', 'size_h')) $table->dropColumn('size_h');
            if (Schema::hasColumn('items', 'size_w')) $table->dropColumn('size_w');
            if (Schema::hasColumn('items', 'capacity')) $table->dropColumn('capacity');
            if (Schema::hasColumn('items', 'type')) $table->dropColumn('type');
        });

        // Kembalikan FK tanpa cascade (opsional)
        if (Schema::hasTable('options')) {
            Schema::table('options', function (Blueprint $table) {
                try { $table->dropForeign(['item_id']); } catch (\Throwable $e) {}
                $table->foreign('item_id')->references('id')->on('items');
            });
        }
    }
};
