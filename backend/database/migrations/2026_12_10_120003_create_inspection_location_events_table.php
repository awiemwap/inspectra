<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::create('inspection_location_events', function(Blueprint $t) {
   $t->ulid('id')->primary(); $t->foreignUlid('tenant_id')->constrained('tenants')->restrictOnDelete();
   $t->ulid('task_id'); $t->ulid('execution_id')->nullable(); $t->foreignId('inspector_id')->constrained('users')->restrictOnDelete();
   $t->foreign(['tenant_id','task_id'])->references(['tenant_id','id'])->on('inspection_tasks')->restrictOnDelete();
   $t->foreign(['tenant_id','execution_id'])->references(['tenant_id','id'])->on('inspection_executions')->restrictOnDelete();
   $t->string('event_type',20); $t->decimal('latitude',10,7)->nullable(); $t->decimal('longitude',10,7)->nullable(); $t->decimal('accuracy_meters',12,3)->nullable(); $t->decimal('distance_meters',12,3)->nullable();
   $t->json('geofence_snapshot')->nullable(); $t->boolean('is_mock_location')->nullable(); $t->string('validation_result',10); $t->string('rejection_reason',50)->nullable(); $t->dateTime('captured_at')->nullable(); $t->dateTime('received_at');
   $t->index(['tenant_id','task_id','received_at'],'ile_task_received');
  });
 }
 public function down(): void { Schema::dropIfExists('inspection_location_events'); }
};
