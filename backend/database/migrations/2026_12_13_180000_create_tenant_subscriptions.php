<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('tenant_subscriptions', function (Blueprint $t): void {
            $t->id();
            $t->foreignUlid('tenant_id')->constrained('tenants')->restrictOnDelete();
            $t->foreignId('plan_version_id')->constrained('subscription_plan_versions')->restrictOnDelete();
            $t->string('state', 16);
            $t->string('base_state', 16);
            $t->string('source', 24);
            $t->dateTime('starts_at');
            $t->dateTime('ends_at');
            $t->dateTime('grace_ends_at');
            $t->unsignedInteger('revision')->default(0);
            $t->dateTime('updated_at');
            $t->unique('tenant_id', 'ts_one_per_tenant');
            $t->unique(['tenant_id', 'id'], 'ts_tenant_id_unique');
        });
        Schema::create('tenant_subscription_events', function (Blueprint $t): void {
            $t->id();
            $t->ulid('tenant_id');
            $t->unsignedBigInteger('subscription_id');
            $t->foreign(['tenant_id', 'subscription_id'], 'tse_subject_fk')->references(['tenant_id', 'id'])->on('tenant_subscriptions')->restrictOnDelete();
            $t->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $t->string('action', 24);
            $t->unsignedInteger('revision');
            $t->string('reason', 250);
            $t->json('before_snapshot')->nullable();
            $t->json('after_snapshot');
            $t->dateTime('created_at');
            $t->unique(['subscription_id', 'revision'], 'tse_revision_unique');
        });
        Schema::create('tenant_commercial_grants', function (Blueprint $t): void {
            $t->id();
            $t->ulid('tenant_id');
            $t->unsignedBigInteger('subscription_id');
            $t->foreign(['tenant_id', 'subscription_id'], 'tcg_subscription_fk')->references(['tenant_id', 'id'])->on('tenant_subscriptions')->restrictOnDelete();
            $t->string('kind', 24);
            $t->string('registry_key', 64);
            $t->string('mode', 16);
            $t->unsignedBigInteger('amount')->nullable();
            $t->dateTime('starts_at');
            $t->dateTime('ends_at');
            $t->dateTime('revoked_at')->nullable();
            $t->unique(['tenant_id', 'id'], 'tcg_tenant_id_unique');
            $t->index(['tenant_id', 'kind', 'registry_key', 'starts_at'], 'tcg_lookup_index');
        });
        Schema::create('tenant_commercial_grant_events', function (Blueprint $t): void {
            $t->id();
            $t->ulid('tenant_id');
            $t->unsignedBigInteger('grant_id');
            $t->foreign(['tenant_id', 'grant_id'], 'tcge_subject_fk')->references(['tenant_id', 'id'])->on('tenant_commercial_grants')->restrictOnDelete();
            $t->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $t->string('action', 24);
            $t->unsignedInteger('revision');
            $t->string('reason', 250);
            $t->json('before_snapshot')->nullable();
            $t->json('after_snapshot');
            $t->dateTime('created_at');
            $t->unique(['grant_id', 'revision'], 'tcge_revision_unique');
        });
    }

    public function down(): void
    {
        // Disposable development rollback only, after backup.
        Schema::dropIfExists('tenant_commercial_grant_events');
        Schema::dropIfExists('tenant_commercial_grants');
        Schema::dropIfExists('tenant_subscription_events');
        Schema::dropIfExists('tenant_subscriptions');
    }
};
