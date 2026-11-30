<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            if (!Schema::hasColumn('bookings', 'tokoh_lakon')) {
                $table->string('tokoh_lakon')->nullable()->after('event_location');
            }
            if (!Schema::hasColumn('bookings', 'team_vendor')) {
                $table->string('team_vendor')->nullable()->after('tokoh_lakon');
            }
            if (!Schema::hasColumn('bookings', 'notes')) {
                $table->text('notes')->nullable()->after('team_vendor');
            }
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            foreach (['tokoh_lakon', 'team_vendor', 'notes'] as $column) {
                if (Schema::hasColumn('bookings', $column)) $table->dropColumn($column);
            }
        });
    }
};
