<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('mobile_api_tokens', function(Blueprint $t): void {
            $t->ulid('id')->primary();
            $t->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $t->foreignUlid('tenant_id')->constrained('tenants')->restrictOnDelete();
            // Do not prevent membership deletion; fresh membership identity is checked on every request.
            $t->ulid('membership_id');
            $t->string('role',16);
            $t->dateTime('membership_updated_at')->nullable();
            $t->char('token_hash',64)->unique();
            $t->char('credential_hash',64);
            $t->string('device_name',80);
            $t->dateTime('created_at');
            $t->dateTime('expires_at');
            $t->dateTime('revoked_at')->nullable();
            $t->unique(['tenant_id','id'],'mat_tenant_token');
            $t->index(['user_id','tenant_id','revoked_at','expires_at'],'mat_user_active');
        });
        Schema::create('mobile_api_checklist_grants', function(Blueprint $t): void {
            $t->ulid('token_id');
            $t->ulid('tenant_id');
            $t->ulid('execution_id');
            $t->foreign(['tenant_id','token_id'],'macg_token_fk')->references(['tenant_id','id'])->on('mobile_api_tokens')->cascadeOnDelete();
            $t->foreign(['tenant_id','execution_id'],'macg_execution_fk')->references(['tenant_id','id'])->on('inspection_executions')->restrictOnDelete();
            $t->primary(['token_id','execution_id'],'macg_pk');
            $t->dateTime('expires_at');
        });
        Schema::create('mobile_api_operations', function(Blueprint $t): void {
            $t->id();
            $t->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $t->foreignUlid('tenant_id')->constrained('tenants')->restrictOnDelete();
            $t->char('operation_id',36);
            $t->char('payload_hash',64);
            $t->string('action',24);
            $t->ulid('subject_id');
            $t->json('response');
            $t->dateTime('created_at');
            $t->unique(['tenant_id','user_id','operation_id'],'mao_operation_unique');
            $t->index(['tenant_id','created_at'],'mao_tenant_created');
        });
    }
    public function down(): void
    {
        Schema::dropIfExists('mobile_api_operations');
        Schema::dropIfExists('mobile_api_checklist_grants');
        Schema::dropIfExists('mobile_api_tokens');
    }
};
