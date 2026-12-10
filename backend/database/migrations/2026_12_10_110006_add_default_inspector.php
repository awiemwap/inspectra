<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {Schema::table('inspection_schedules',function(Blueprint $table){$table->foreignId('default_inspector_id')->nullable()->constrained('users')->restrictOnDelete();});}
 public function down(): void {Schema::table('inspection_schedules',function(Blueprint $table){$table->dropConstrainedForeignId('default_inspector_id');});}
};
