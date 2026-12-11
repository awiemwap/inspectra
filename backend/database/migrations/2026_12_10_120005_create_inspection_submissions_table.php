<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::create('inspection_submissions',function(Blueprint $t){$t->ulid('id')->primary();$t->foreignUlid('tenant_id')->constrained('tenants')->restrictOnDelete();$t->ulid('execution_id');$t->unsignedInteger('revision');$t->foreignId('inspector_id')->constrained('users')->restrictOnDelete();$t->json('summary');$t->json('answer_manifest');$t->dateTime('submitted_at');$t->unique(['tenant_id','execution_id','revision'],'is_revision_unique');$t->unique(['tenant_id','id']);$t->foreign(['tenant_id','execution_id'])->references(['tenant_id','id'])->on('inspection_executions')->restrictOnDelete();});
  Schema::create('inspection_findings',function(Blueprint $t){$t->ulid('id')->primary();$t->foreignUlid('tenant_id')->constrained('tenants')->restrictOnDelete();$t->ulid('submission_id');$t->ulid('question_id');$t->json('detail');$t->unique(['tenant_id','submission_id','question_id'],'if_question_unique');$t->foreign(['tenant_id','submission_id'])->references(['tenant_id','id'])->on('inspection_submissions')->restrictOnDelete();});
  Schema::create('inspection_reviews',function(Blueprint $t){$t->ulid('id')->primary();$t->foreignUlid('tenant_id')->constrained('tenants')->restrictOnDelete();$t->ulid('submission_id');$t->foreignId('reviewer_id')->constrained('users')->restrictOnDelete();$t->string('decision',20);$t->text('notes')->nullable();$t->dateTime('reviewed_at');$t->unique(['tenant_id','submission_id']);$t->foreign(['tenant_id','submission_id'])->references(['tenant_id','id'])->on('inspection_submissions')->restrictOnDelete();});
 }
 public function down(): void {Schema::dropIfExists('inspection_reviews');Schema::dropIfExists('inspection_findings');Schema::dropIfExists('inspection_submissions');}
};
