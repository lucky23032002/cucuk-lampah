<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('editor_tasks', function (Blueprint $table) {
            $table->json('vendor_instagrams')->nullable()->after('notes');
        });
    }

    public function down(): void
    {
        Schema::table('editor_tasks', function (Blueprint $table) {
            $table->dropColumn('vendor_instagrams');
        });
    }
};
