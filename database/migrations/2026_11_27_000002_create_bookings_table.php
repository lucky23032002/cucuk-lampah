<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('client_name');
            $table->string('client_email')->nullable();
            $table->string('client_phone');
            $table->text('client_address')->nullable();
            $table->string('event_type')->nullable();
            $table->date('event_date');
            $table->string('event_time')->nullable();
            $table->string('event_location');
            $table->unsignedInteger('dancer_count');
            $table->unsignedBigInteger('total');
            $table->enum('payment_choice', ['dp','lunas']);
            $table->unsignedBigInteger('transfer_amount');
            $table->string('payment_proof');
            $table->enum('status', ['menunggu_verifikasi','diterima','ditolak'])->default('menunggu_verifikasi');
            $table->text('admin_note')->nullable();
            $table->foreignId('invoice_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('bookings'); }
};
