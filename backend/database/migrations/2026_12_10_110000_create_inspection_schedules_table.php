<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void { Schema::create('inspection_schedules', function(Blueprint $t) {
 $t->ulid('id')->primary(); $t->foreignUlid('tenant_id')->constrained('tenants')->restrictOnDelete(); $t->unique(['tenant_id','id']);
 $t->ulid('inspection_assignment_id'); $t->foreign(['tenant_id','inspection_assignment_id'])->references(['tenant_id','id'])->on('inspection_assignments')->restrictOnDelete();$t->string('code',50); $t->string('name',150); $t->string('frequency',20); $t->unsignedInteger('interval')->default(1); $t->string('timezone',64); $t->date('start_date'); $t->date('end_date')->nullable(); $t->dateTime('next_run_at')->nullable(); $t->boolean('is_active')->default(true); $t->unique(['tenant_id','code']); $t->index(['is_active','next_run_at']);
 $t->timestamps(); }); }
 public function down(): void { Schema::dropIfExists('inspection_schedules'); }
};
