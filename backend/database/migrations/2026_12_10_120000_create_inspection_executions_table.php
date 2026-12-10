<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::create('inspection_executions', function(Blueprint $t) {
   $t->ulid('id')->primary(); $t->foreignUlid('tenant_id')->constrained('tenants')->restrictOnDelete();
   $t->ulid('task_id'); $t->ulid('version_id'); $t->foreignId('inspector_id')->constrained('users')->restrictOnDelete();
   $t->string('status',20)->default('in_progress'); $t->json('template_snapshot'); $t->dateTime('started_at'); $t->dateTime('submitted_at')->nullable(); $t->timestamps();
   $t->unique(['tenant_id','id']); $t->unique(['tenant_id','task_id']); $t->unique(['tenant_id','id','version_id'],'ie_version_unique');
   $t->foreign(['tenant_id','task_id'])->references(['tenant_id','id'])->on('inspection_tasks')->restrictOnDelete();
   $t->foreign(['tenant_id','version_id'])->references(['tenant_id','id'])->on('inspection_template_versions')->restrictOnDelete();
  });
 }
 public function down(): void { Schema::dropIfExists('inspection_executions'); }
};
