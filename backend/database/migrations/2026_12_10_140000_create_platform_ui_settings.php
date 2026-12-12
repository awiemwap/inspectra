<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
return new class extends Migration {
 public function up(): void {
  Schema::create('platform_ui_settings', function(Blueprint $t){$t->unsignedTinyInteger('id')->primary();$t->json('settings')->nullable();$t->unsignedBigInteger('revision')->default(0);$t->timestamps();});
  DB::table('platform_ui_settings')->insert(['id'=>1,'revision'=>0]);
  Schema::create('platform_ui_setting_events', function(Blueprint $t){$t->id();$t->unsignedBigInteger('revision')->unique();$t->foreignId('actor_id')->constrained('users')->restrictOnDelete();$t->json('previous_settings');$t->json('new_settings');$t->timestamp('created_at');});
 }
 public function down(): void {Schema::dropIfExists('platform_ui_setting_events');Schema::dropIfExists('platform_ui_settings');}
};
