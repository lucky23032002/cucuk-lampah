<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->string('gmaps_url', 500)->nullable()->after('event_location');
        });

        Schema::table('invoices', function (Blueprint $table) {
            $table->string('gmaps_url', 500)->nullable()->after('event_location');
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn('gmaps_url');
        });

        Schema::table('invoices', function (Blueprint $table) {
            $table->dropColumn('gmaps_url');
        });
    }
};
