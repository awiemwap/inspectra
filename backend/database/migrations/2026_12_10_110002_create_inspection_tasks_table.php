<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void { Schema::create('inspection_tasks', function(Blueprint $t) {
 $t->ulid('id')->primary(); $t->foreignUlid('tenant_id')->constrained('tenants')->restrictOnDelete(); $t->unique(['tenant_id','id']);
 $t->ulid('schedule_id'); $t->foreign(['tenant_id','schedule_id'])->references(['tenant_id','id'])->on('inspection_schedules')->restrictOnDelete();$t->ulid('asset_id'); $t->foreign(['tenant_id','asset_id'])->references(['tenant_id','id'])->on('assets')->restrictOnDelete();$t->ulid('version_id'); $t->foreign(['tenant_id','version_id'])->references(['tenant_id','id'])->on('inspection_template_versions')->restrictOnDelete();$t->dateTime('due_at'); $t->string('status',20)->default('pending'); $t->unique(['tenant_id','schedule_id','asset_id','due_at'],'it_occurrence_unique'); $t->index(['tenant_id','status','due_at']);
 $t->timestamps(); }); }
 public function down(): void { Schema::dropIfExists('inspection_tasks'); }
};
