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
        Schema::table('items', function(Blueprint $table){
    if (Schema::hasColumn('items','capacity')) $table->dropColumn('capacity');
    if (Schema::hasColumn('items','size_w')) $table->dropColumn('size_w');
    if (Schema::hasColumn('items','size_h')) $table->dropColumn('size_h');
});

    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('items', function (Blueprint $table) {
            //
        });
    }
};
