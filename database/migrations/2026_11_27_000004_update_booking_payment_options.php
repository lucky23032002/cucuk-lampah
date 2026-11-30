<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;

return new class extends Migration {
    public function up(): void
    {
        // Project ini menggunakan MySQL/MariaDB pada Laragon.
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE bookings MODIFY payment_choice ENUM('dp','lunas','booking') NOT NULL DEFAULT 'booking'");
            DB::statement('ALTER TABLE bookings MODIFY payment_proof VARCHAR(255) NULL');
        } else {
            Schema::table('bookings', function (Blueprint $table) {
                $table->string('payment_choice')->default('booking')->change();
                $table->string('payment_proof')->nullable()->change();
            });
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("UPDATE bookings SET payment_choice = 'dp' WHERE payment_choice = 'booking'");
            DB::statement("ALTER TABLE bookings MODIFY payment_choice ENUM('dp','lunas') NOT NULL DEFAULT 'dp'");
            // Tetap nullable agar data booking tanpa bukti tidak gagal saat rollback.
        }
    }
};
