<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
 Schema::table('finding_action_plans',fn(Blueprint $t)=>$t->unique(['tenant_id','finding_id','revision','id'],'fap_work_order_unique'));
 Schema::create('work_orders',function(Blueprint $t){$t->ulid('id')->primary();$t->foreignUlid('tenant_id')->constrained('tenants')->restrictOnDelete();$t->string('number',50);$t->string('title',150);$t->text('description');$t->foreignId('assigned_user_id')->constrained('users')->restrictOnDelete();$t->foreignId('created_by')->constrained('users')->restrictOnDelete();$t->string('priority',20);$t->string('status',20);$t->unsignedInteger('revision')->default(1);$t->timestamps();$t->unique(['tenant_id','id']);$t->unique(['tenant_id','number']);$t->index(['tenant_id','assigned_user_id','status']);});
 Schema::create('work_order_items',function(Blueprint $t){$t->ulid('id')->primary();$t->foreignUlid('tenant_id')->constrained('tenants')->restrictOnDelete();$t->ulid('work_order_id');$t->ulid('finding_id');$t->unsignedInteger('plan_revision');$t->ulid('approved_plan_id');$t->string('status',20)->default('assigned');$t->unique(['tenant_id','finding_id']);$t->foreign(['tenant_id','work_order_id'],'woi_order_fk')->references(['tenant_id','id'])->on('work_orders')->restrictOnDelete();$t->foreign(['tenant_id','finding_id','plan_revision','approved_plan_id'],'woi_plan_revision_fk')->references(['tenant_id','finding_id','revision','id'])->on('finding_action_plans')->restrictOnDelete();$t->foreign(['tenant_id','approved_plan_id'],'woi_approval_fk')->references(['tenant_id','plan_id'])->on('finding_action_plan_approvals')->restrictOnDelete();});
 Schema::create('work_order_events',function(Blueprint $t){$t->ulid('id')->primary();$t->foreignUlid('tenant_id')->constrained('tenants')->restrictOnDelete();$t->ulid('work_order_id');$t->foreignId('actor_id')->constrained('users')->restrictOnDelete();$t->foreignId('assigned_user_id')->constrained('users')->restrictOnDelete();$t->string('event',20);$t->text('notes')->nullable();$t->dateTime('created_at');$t->foreign(['tenant_id','work_order_id'],'woe_order_fk')->references(['tenant_id','id'])->on('work_orders')->restrictOnDelete();});
 }
 public function down(): void {Schema::dropIfExists('work_order_events');Schema::dropIfExists('work_order_items');Schema::dropIfExists('work_orders');Schema::table('finding_action_plans',fn(Blueprint $t)=>$t->dropUnique('fap_work_order_unique'));}
};
