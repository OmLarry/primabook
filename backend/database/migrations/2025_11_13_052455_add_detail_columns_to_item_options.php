<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
   public function up(): void
{
    Schema::table('item_options', function (Blueprint $table) {
        if (!Schema::hasColumn('item_options', 'capacity')) {
            $table->integer('capacity')->nullable()->after('name');
        }
        if (!Schema::hasColumn('item_options', 'size_w')) {
            $table->decimal('size_w', 8, 2)->nullable()->after('capacity');
        }
        if (!Schema::hasColumn('item_options', 'size_h')) {
            $table->decimal('size_h', 8, 2)->nullable()->after('size_w');
        }
        if (!Schema::hasColumn('item_options', 'status')) {
            $table->string('status', 20)->default('available')->after('size_h'); // available / maintenance / unavailable
        }
        // thumbnail/image column if not exists
        if (!Schema::hasColumn('item_options', 'image_url')) {
            $table->string('image_url')->nullable()->after('status');
        }
    });
}

public function down(): void
{
    Schema::table('item_options', function (Blueprint $table) {
        $table->dropColumn(['capacity','size_w','size_h','status','image_url']);
    });
}
};
