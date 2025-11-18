<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            // ✅ Tambahkan kolom jika belum ada
            if (!Schema::hasColumn('bookings', 'status')) {
                $table->string('status')->default('pending')->index()->after('time');
            }

            if (!Schema::hasColumn('bookings', 'payment_status')) {
                $table->string('payment_status')->default('unpaid')->index()->after('status');
            }

            if (!Schema::hasColumn('bookings', 'paid_amount')) {
                $table->decimal('paid_amount', 12, 2)->nullable()->after('payment_status');
            }

            if (!Schema::hasColumn('bookings', 'meta')) {
                $table->json('meta')->nullable()->after('paid_amount');
            }

            // ✅ Pastikan ada constraint unik (option_id + date + time)
            $exists = collect(Schema::getConnection()->select(
                "SHOW INDEXES FROM bookings WHERE Key_name = 'bookings_option_date_time_unique'"
            ))->isNotEmpty();

            if (!$exists) {
                $table->unique(['option_id', 'date', 'time'], 'bookings_option_date_time_unique');
            }
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropUnique('bookings_option_date_time_unique');
            $table->dropColumn(['status', 'payment_status', 'paid_amount', 'meta']);
        });
    }
};
