<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('costumes', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('category')->default('lakon');
            $table->text('description')->nullable();
            $table->string('photo')->nullable();
            $table->boolean('is_published')->default(true);
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('wa_reminders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('recipient_type'); // penari | admin
            $table->string('recipient_name');
            $table->string('phone');
            $table->text('message');
            $table->string('status')->default('manual'); // sent | manual | failed
            $table->text('response')->nullable();
            $table->date('target_date');
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
            $table->index(['target_date', 'invoice_id']);
        });

        Schema::table('bookings', function (Blueprint $table) {
            if (!Schema::hasColumn('bookings', 'package_id')) {
                $table->foreignId('package_id')->nullable()->after('event_type')->constrained()->nullOnDelete();
            }
        });

        Schema::table('vendor_profiles', function (Blueprint $table) {
            if (!Schema::hasColumn('vendor_profiles', 'wa_gateway_url')) {
                $table->string('wa_gateway_url')->nullable()->after('whatsapp');
            }
            if (!Schema::hasColumn('vendor_profiles', 'wa_gateway_token')) {
                $table->string('wa_gateway_token')->nullable()->after('wa_gateway_url');
            }
        });
    }

    public function down(): void
    {
        Schema::table('vendor_profiles', function (Blueprint $table) {
            foreach (['wa_gateway_url', 'wa_gateway_token'] as $col) {
                if (Schema::hasColumn('vendor_profiles', $col)) $table->dropColumn($col);
            }
        });
        Schema::table('bookings', function (Blueprint $table) {
            if (Schema::hasColumn('bookings', 'package_id')) {
                $table->dropConstrainedForeignId('package_id');
            }
        });
        Schema::dropIfExists('wa_reminders');
        Schema::dropIfExists('costumes');
    }
};
