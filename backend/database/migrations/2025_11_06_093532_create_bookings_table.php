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
        Schema::create('bookings', function (Blueprint $t) {
            $t->id();
            $t->string('code',20)->unique();
            $t->foreignId('user_id')->constrained('users');         // users bawaan Laravel
            $t->foreignId('item_id')->constrained('items');         // FK -> items.id
            $t->foreignId('option_id')->constrained('item_options'); // FK -> item_options.id
            $t->date('date');
            $t->time('time');
            $t->enum('status',['pending','paid','cancelled','completed'])->default('pending');
            $t->text('notes')->nullable();
            $t->timestamps();
            $t->unique(['option_id','date','time']);
        });


    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};
