<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void { Schema::table('inspection_schedules',fn(Blueprint $t)=>$t->dateTime('generation_completed_at')->nullable()); }
 public function down(): void { Schema::table('inspection_schedules',fn(Blueprint $t)=>$t->dropColumn('generation_completed_at')); }
};
