<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('booking_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_booking_id')->constrained()->cascadeOnDelete();
            $table->string('payment_code')->unique();
            $table->string('type')->default('dp'); // dp, cicilan, pelunasan
            $table->unsignedBigInteger('amount');
            $table->date('paid_at');
            $table->string('proof');
            $table->string('status')->default('pending'); // pending, verified, rejected
            $table->text('client_note')->nullable();
            $table->text('admin_note')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
            $table->index(['client_booking_id', 'status']);
        });
    }
    public function down(): void { Schema::dropIfExists('booking_payments'); }
};
