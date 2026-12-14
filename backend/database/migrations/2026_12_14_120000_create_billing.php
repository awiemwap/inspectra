<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('billing_invoices', function (Blueprint $t): void {
            $t->ulid('id')->primary();
            $t->ulid('tenant_id');
            $t->unsignedBigInteger('subscription_id');
            $t->foreign(['tenant_id','subscription_id'],'bi_subscription_fk')->references(['tenant_id','id'])->on('tenant_subscriptions')->restrictOnDelete();
            $t->foreignId('plan_version_id')->constrained('subscription_plan_versions')->restrictOnDelete();
            $t->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $t->ulid('request_key');
            $t->unsignedInteger('subscription_revision');
            $t->string('plan_name',120);
            $t->string('billing_interval',16);
            $t->string('currency',3);
            $t->unsignedBigInteger('amount_minor');
            $t->text('payee_snapshot');
            $t->string('status',16);
            $t->unsignedInteger('revision')->default(0);
            $t->dateTime('created_at');
            $t->dateTime('expires_at');
            $t->dateTime('updated_at');
            $t->unique(['tenant_id','id'],'bi_tenant_id_unique');
            $t->unique(['tenant_id','request_key'],'bi_request_unique');
            $t->index(['tenant_id','status'],'bi_tenant_status');
            $t->index(['status','created_at'],'bi_review_queue');
        });
        Schema::create('billing_submissions', function (Blueprint $t): void {
            $t->ulid('invoice_id')->primary();
            $t->ulid('tenant_id');
            $t->foreign(['tenant_id','invoice_id'],'bs_invoice_fk')->references(['tenant_id','id'])->on('billing_invoices')->restrictOnDelete();
            $t->foreignId('submitted_by')->constrained('users')->restrictOnDelete();
            $t->string('claimed_reference',80);
            $t->string('proof_mime',24)->nullable();
            $t->unsignedInteger('proof_size')->nullable();
            $t->string('proof_sha256',64)->nullable();
            $t->longText('proof_payload')->nullable();
            $t->dateTime('created_at');
        });
        Schema::create('billing_verified_payments', function (Blueprint $t): void {
            $t->ulid('invoice_id')->primary();
            $t->ulid('tenant_id');
            $t->foreign(['tenant_id','invoice_id'],'bvp_invoice_fk')->references(['tenant_id','id'])->on('billing_invoices')->restrictOnDelete();
            $t->foreign('invoice_id','bvp_submission_fk')->references('invoice_id')->on('billing_submissions')->restrictOnDelete();
            $t->foreignId('verified_by')->constrained('users')->restrictOnDelete();
            $t->string('bank_reference',80);
            $t->string('reference_key',64)->unique();
            $t->string('currency',3);
            $t->unsignedBigInteger('amount_minor');
            $t->dateTime('verified_at');
            $t->unsignedInteger('applied_revision')->nullable();
        });
        Schema::create('billing_invoice_events', function (Blueprint $t): void {
            $t->id();
            $t->ulid('invoice_id');
            $t->ulid('tenant_id');
            $t->foreign(['tenant_id','invoice_id'],'bie_invoice_fk')->references(['tenant_id','id'])->on('billing_invoices')->restrictOnDelete();
            $t->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $t->unsignedInteger('revision');
            $t->string('action',16);
            $t->string('from_state',16)->nullable();
            $t->string('to_state',16);
            $t->string('reason',250);
            $t->dateTime('created_at');
            $t->unique(['invoice_id','revision'],'bie_revision_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('billing_invoice_events');
        Schema::dropIfExists('billing_verified_payments');
        Schema::dropIfExists('billing_submissions');
        Schema::dropIfExists('billing_invoices');
    }
};
