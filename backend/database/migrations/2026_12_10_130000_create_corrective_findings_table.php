<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::create('corrective_findings',function(Blueprint $t){
   $t->ulid('id')->primary();$t->foreignUlid('tenant_id')->constrained('tenants')->restrictOnDelete();
   $t->ulid('submission_id');$t->ulid('question_id');
   $t->string('status',20)->default('open');$t->string('severity',20)->default('unclassified');
   $t->dateTime('opened_at');$t->timestamps();
   $t->unique(['tenant_id','id']);$t->unique(['tenant_id','submission_id','question_id'],'cf_source_unique');
   $t->foreign(['tenant_id','submission_id','question_id'],'cf_source_fk')->references(['tenant_id','submission_id','question_id'])->on('inspection_findings')->restrictOnDelete();
   $t->index(['tenant_id','status','severity']);
  });
 }
 public function down(): void {Schema::dropIfExists('corrective_findings');}
};
