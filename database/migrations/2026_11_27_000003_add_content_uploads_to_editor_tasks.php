<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void { Schema::table('editor_tasks', function (Blueprint $table) { $table->string('foto_file')->nullable(); $table->string('video_file')->nullable(); }); }
 public function down(): void { Schema::table('editor_tasks', function (Blueprint $table) { $table->dropColumn(['foto_file','video_file']); }); }
};
