<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('accounts', function (Blueprint $t) {
            $t->id();
            $t->string('code')->unique();
            $t->string('name');
            $t->string('type');                       // asset, liability, equity, income, expense
            $t->boolean('is_cash')->default(false);
            $t->timestamps();
        });
        Schema::create('journal_entries', function (Blueprint $t) {
            $t->id();
            $t->date('date');
            $t->string('ref')->nullable();
            $t->string('description');
            $t->string('source_type')->default('manual'); // manual, payment, team_fee, partner_fee
            $t->unsignedBigInteger('source_id')->nullable();
            $t->unsignedBigInteger('created_by')->nullable();
            $t->timestamps();
            $t->index('date');
        });
        Schema::create('journal_lines', function (Blueprint $t) {
            $t->id();
            $t->foreignId('journal_entry_id')->constrained()->cascadeOnDelete();
            $t->foreignId('account_id')->constrained();
            $t->unsignedBigInteger('debit')->default(0);
            $t->unsignedBigInteger('credit')->default(0);
        });
        Schema::create('assets', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->foreignId('account_id')->constrained();
            $t->date('purchase_date');
            $t->unsignedBigInteger('cost');
            $t->unsignedInteger('useful_life_months')->default(36);
            $t->unsignedBigInteger('journal_entry_id')->nullable();
            $t->timestamps();
        });
    }
    public function down(): void
    {
        Schema::dropIfExists('assets');
        Schema::dropIfExists('journal_lines');
        Schema::dropIfExists('journal_entries');
        Schema::dropIfExists('accounts');
    }
};
