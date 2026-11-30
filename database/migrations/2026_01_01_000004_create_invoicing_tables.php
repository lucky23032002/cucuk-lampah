<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('invoices', function (Blueprint $t) {
            $t->id();
            $t->string('number')->unique();
            $t->date('invoice_date');
            $t->date('due_date')->nullable();
            $t->string('client_name');
            $t->string('client_phone')->nullable();
            $t->text('client_address')->nullable();
            $t->string('event_type')->nullable();
            $t->date('event_date')->nullable();
            $t->string('event_time')->nullable();
            $t->string('event_location')->nullable();
            $t->foreignId('package_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('partner_id')->nullable()->constrained()->nullOnDelete();
            $t->unsignedBigInteger('subtotal')->default(0);
            $t->unsignedBigInteger('discount')->default(0);
            $t->unsignedBigInteger('total')->default(0);
            $t->unsignedBigInteger('partner_fee')->default(0);
            $t->date('partner_fee_paid_at')->nullable();
            $t->unsignedBigInteger('partner_fee_entry_id')->nullable();
            $t->text('notes')->nullable();
            $t->text('mou_clauses')->nullable();
            $t->unsignedBigInteger('created_by')->nullable();
            $t->timestamps();
        });

        Schema::create('invoice_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('invoice_id')->constrained()->cascadeOnDelete();
            $t->string('description');
            $t->unsignedInteger('qty')->default(1);
            $t->unsignedBigInteger('price')->default(0);
        });

        Schema::create('invoice_team', function (Blueprint $t) {
            $t->id();
            $t->foreignId('invoice_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('role');
            $t->unsignedBigInteger('fee')->default(0);
            $t->date('paid_at')->nullable();
            $t->unsignedBigInteger('journal_entry_id')->nullable();
        });

        Schema::create('payments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('invoice_id')->constrained()->cascadeOnDelete();
            $t->string('receipt_number')->unique();
            $t->date('paid_at');
            $t->unsignedBigInteger('amount');
            $t->string('type')->default('dp');        // dp, cicilan, pelunasan
            $t->string('method')->default('transfer'); // tunai, transfer
            $t->string('note')->nullable();
            $t->string('proof')->nullable();
            $t->unsignedBigInteger('journal_entry_id')->nullable();
            $t->unsignedBigInteger('created_by')->nullable();
            $t->timestamps();
        });

        Schema::create('editor_tasks', function (Blueprint $t) {
            $t->id();
            $t->foreignId('invoice_id')->unique()->constrained()->cascadeOnDelete();
            $t->string('link_foto')->nullable();
            $t->string('link_video')->nullable();
            $t->string('photo_status')->default('belum');
            $t->string('video_status')->default('belum');
            $t->date('deadline')->nullable();
            $t->text('notes')->nullable();
            $t->timestamps();
        });
    }
    public function down(): void
    {
        foreach (['editor_tasks', 'payments', 'invoice_team', 'invoice_items', 'invoices'] as $tb) Schema::dropIfExists($tb);
    }
};
