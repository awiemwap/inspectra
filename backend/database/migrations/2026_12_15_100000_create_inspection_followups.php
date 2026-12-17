<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('inspection_rechecks', function (Blueprint $t) {
            $t->ulid('id')->primary();
            $t->foreignUlid('tenant_id')->constrained('tenants')->restrictOnDelete();
            $t->ulid('original_submission_id');
            $t->ulid('task_id');
            $t->foreignId('requested_by')->constrained('users')->restrictOnDelete();
            $t->text('note');
            $t->dateTime('requested_at');
            $t->unique(['tenant_id','task_id'], 'ir_task_unique');
            $t->index(['tenant_id','original_submission_id'], 'ir_source_idx');
            $t->foreign(['tenant_id','original_submission_id'],'ir_source_fk')->references(['tenant_id','id'])->on('inspection_submissions')->restrictOnDelete();
            $t->foreign(['tenant_id','task_id'],'ir_task_fk')->references(['tenant_id','id'])->on('inspection_tasks')->restrictOnDelete();
        });
        Schema::create('inspection_finding_resolutions', function (Blueprint $t) {
            $t->ulid('id')->primary();
            $t->foreignUlid('tenant_id')->constrained('tenants')->restrictOnDelete();
            $t->ulid('finding_id');
            $t->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $t->string('method',20);
            $t->text('note')->nullable();
            $t->dateTime('resolved_at');
            $t->ulid('recheck_submission_id')->nullable();
            $t->unique(['tenant_id','finding_id'],'ifr_finding_unique');
            $t->foreign(['tenant_id','finding_id'],'ifr_finding_fk')->references(['tenant_id','id'])->on('corrective_findings')->restrictOnDelete();
            $t->foreign(['tenant_id','recheck_submission_id'],'ifr_recheck_fk')->references(['tenant_id','id'])->on('inspection_submissions')->restrictOnDelete();
        });
    }
    public function down(): void {
        Schema::dropIfExists('inspection_finding_resolutions');
        Schema::dropIfExists('inspection_rechecks');
    }
};
