<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void {
        if (!Schema::hasColumn('users', 'roles')) {
            Schema::table('users', function (Blueprint $table) { $table->json('roles')->nullable(); });
        }
        DB::table('users')->whereNull('roles')->get(['id','role'])->each(function ($user) {
            DB::table('users')->where('id',$user->id)->update(['roles'=>json_encode([$user->role])]);
        });
    }
    public function down(): void {
        if (Schema::hasColumn('users','roles')) Schema::table('users', fn (Blueprint $table) => $table->dropColumn('roles'));
    }
};
