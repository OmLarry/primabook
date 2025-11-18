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
        Schema::create('items', function (Blueprint $t) {
            $t->id(); // bigIncrements UNSIGNED
            $t->string('name');
            $t->string('slug')->unique();
            $t->boolean('show_in_menu')->default(true);
            $t->time('slot_start');
            $t->time('slot_end');
            $t->integer('slot_interval')->default(60);
            $t->timestamps();
        });


    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('items');
    }
};
