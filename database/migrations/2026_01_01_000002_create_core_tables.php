<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('vendor_profiles', function (Blueprint $t) {
            $t->id();
            $t->string('name')->default('Cucuk Lampah');
            $t->string('tagline')->nullable();
            $t->text('address')->nullable();
            $t->string('email')->nullable();
            $t->string('whatsapp')->nullable();
            $t->string('bank_name')->nullable();
            $t->string('bank_account')->nullable();
            $t->string('bank_holder')->nullable();
            $t->string('signer_name')->nullable();
            $t->string('city')->nullable();
            $t->string('photo')->nullable();
            $t->string('signature')->nullable();
            $t->text('invoice_note')->nullable();
            $t->timestamps();
        });

        Schema::create('packages', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('category')->default('lainnya');
            $t->text('description')->nullable();
            $t->text('items')->nullable();            // satu fasilitas per baris
            $t->unsignedBigInteger('price')->default(0);
            $t->boolean('is_published')->default(true);
            $t->unsignedInteger('sort')->default(0);
            $t->timestamps();
        });

        Schema::create('partners', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('type')->default('WO');        // WO, Catering, Venue, dll
            $t->string('contact_person')->nullable();
            $t->string('phone')->nullable();
            $t->string('email')->nullable();
            $t->text('address')->nullable();
            $t->string('fee_type')->default('percent'); // percent | fixed
            $t->decimal('fee_value', 12, 2)->default(0);
            $t->text('notes')->nullable();
            $t->timestamps();
        });
    }
    public function down(): void
    {
        Schema::dropIfExists('partners');
        Schema::dropIfExists('packages');
        Schema::dropIfExists('vendor_profiles');
    }
};
