<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
 Schema::create('finding_action_plans',function(Blueprint $t){
 $t->ulid('id')->primary();$t->foreignUlid('tenant_id')->constrained('tenants')->restrictOnDelete();$t->ulid('finding_id');$t->unsignedInteger('revision');$t->unsignedInteger('risk_revision');
 foreach(['root_cause','immediate_action','corrective_action','preventive_action','acceptance_criteria'] as $field)$t->text($field);
 $t->foreignId('created_by')->constrained('users')->restrictOnDelete();$t->dateTime('created_at');
 $t->unique(['tenant_id','id']);$t->unique(['tenant_id','finding_id','revision'],'fap_revision_unique');
 $t->foreign(['tenant_id','finding_id','risk_revision'],'fap_risk_fk')->references(['tenant_id','finding_id','revision'])->on('finding_risk_assessments')->restrictOnDelete();
 });
 Schema::create('finding_action_plan_approvals',function(Blueprint $t){
 $t->ulid('id')->primary();$t->foreignUlid('tenant_id')->constrained('tenants')->restrictOnDelete();$t->ulid('plan_id');$t->foreignId('approved_by')->constrained('users')->restrictOnDelete();$t->dateTime('approved_at');$t->unique(['tenant_id','plan_id'],'fapa_plan_unique');$t->foreign(['tenant_id','plan_id'],'fapa_plan_fk')->references(['tenant_id','id'])->on('finding_action_plans')->restrictOnDelete();
 });}
 public function down(): void {Schema::dropIfExists('finding_action_plan_approvals');Schema::dropIfExists('finding_action_plans');}
};
