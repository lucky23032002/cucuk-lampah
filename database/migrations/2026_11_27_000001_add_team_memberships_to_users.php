<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_dancer')->default(false)->after('is_active');
            $table->boolean('is_content_team')->default(false)->after('is_dancer');
        });

        // Pertahankan akun lama: fotografer/videografer/editor masuk Tim Konten.
        DB::table('users')->whereIn('role', ['fotografer', 'videografer', 'editor_foto', 'editor_video', 'asisten'])
            ->update(['is_content_team' => true, 'role' => 'member']);

        if (Schema::hasTable('invoice_team')) {
            DB::table('invoice_team')->whereIn('role', ['fotografer', 'videografer', 'editor_foto', 'editor_video', 'asisten'])
                ->update(['role' => 'konten']);
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['is_dancer', 'is_content_team']);
        });
    }
};
