<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::table('inspection_questions',fn(Blueprint $t)=>$t->unique(['tenant_id','id','version_id'],'iq_version_unique'));
  Schema::create('inspection_answers',function(Blueprint $t){
   $t->ulid('id')->primary(); $t->foreignUlid('tenant_id')->constrained('tenants')->restrictOnDelete();
   $t->ulid('execution_id'); $t->ulid('question_id'); $t->ulid('version_id'); $t->json('value')->nullable(); $t->text('notes')->nullable(); $t->timestamps();
   $t->unique(['tenant_id','id']); $t->unique(['tenant_id','execution_id','question_id'],'ia_question_unique');
   $t->foreign(['tenant_id','execution_id','version_id'],'ia_execution_fk')->references(['tenant_id','id','version_id'])->on('inspection_executions')->restrictOnDelete();
   $t->foreign(['tenant_id','question_id','version_id'],'ia_question_fk')->references(['tenant_id','id','version_id'])->on('inspection_questions')->restrictOnDelete();
  });
 }
 public function down(): void { Schema::dropIfExists('inspection_answers'); Schema::table('inspection_questions',fn(Blueprint $t)=>$t->dropUnique('iq_version_unique')); }
};
