<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::table('tenants',fn(Blueprint $t)=>$t->string('inspection_qr_policy',20)->default('standard'));
  Schema::create('inspection_qr_events',function(Blueprint $t){
   $t->ulid('id')->primary(); $t->foreignUlid('tenant_id')->constrained('tenants')->restrictOnDelete(); $t->ulid('task_id'); $t->foreignId('inspector_id')->constrained('users')->restrictOnDelete();
   $t->string('event_type',20); $t->string('policy',20); $t->string('result',10); $t->string('reason',50)->nullable(); $t->dateTime('received_at');
   $t->foreign(['tenant_id','task_id'])->references(['tenant_id','id'])->on('inspection_tasks')->restrictOnDelete();
  });
 }
 public function down(): void {Schema::dropIfExists('inspection_qr_events');Schema::table('tenants',fn(Blueprint $t)=>$t->dropColumn('inspection_qr_policy'));}
};
