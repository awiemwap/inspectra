<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void { Schema::create('schedule_assets', function(Blueprint $t) {
 $t->ulid('id')->primary(); $t->foreignUlid('tenant_id')->constrained('tenants')->restrictOnDelete(); $t->unique(['tenant_id','id']);
 $t->ulid('schedule_id'); $t->foreign(['tenant_id','schedule_id'])->references(['tenant_id','id'])->on('inspection_schedules')->restrictOnDelete();$t->ulid('asset_id'); $t->foreign(['tenant_id','asset_id'])->references(['tenant_id','id'])->on('assets')->restrictOnDelete();$t->unique(['tenant_id','schedule_id','asset_id']);
 $t->timestamps(); }); }
 public function down(): void { Schema::dropIfExists('schedule_assets'); }
};
