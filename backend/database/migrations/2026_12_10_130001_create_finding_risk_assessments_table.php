<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {Schema::create('finding_risk_assessments',function(Blueprint $t){
 $t->ulid('id')->primary();$t->foreignUlid('tenant_id')->constrained('tenants')->restrictOnDelete();$t->ulid('finding_id');
 $t->unsignedInteger('revision');$t->unsignedTinyInteger('likelihood');$t->unsignedTinyInteger('impact');$t->unsignedTinyInteger('score');$t->string('severity',20);$t->text('notes');$t->foreignId('classified_by')->constrained('users')->restrictOnDelete();$t->dateTime('classified_at');
 $t->unique(['tenant_id','finding_id','revision'],'fra_revision_unique');$t->foreign(['tenant_id','finding_id'],'fra_finding_fk')->references(['tenant_id','id'])->on('corrective_findings')->restrictOnDelete();
 });}
 public function down(): void {Schema::dropIfExists('finding_risk_assessments');}
};
