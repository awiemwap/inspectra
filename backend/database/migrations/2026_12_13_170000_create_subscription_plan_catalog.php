<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subscription_plans', function (Blueprint $table): void {
            $table->id();
            $table->string('slug', 80)->unique();
            $table->timestamps();
        });

        Schema::create('subscription_plan_versions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('plan_id')->constrained('subscription_plans')->restrictOnDelete();
            $table->unsignedInteger('version_number');
            $table->unsignedInteger('edit_revision')->default(0);
            $table->unsignedInteger('registry_version');
            // One draft per plan; NULL for each immutable published version.
            // MariaDB/MySQL and SQLite unique indexes allow multiple NULLs.
            $table->unsignedTinyInteger('draft_slot')->nullable();
            $table->string('status', 16);
            $table->string('name', 120);
            $table->text('description')->nullable();
            $table->string('currency', 3);
            $table->string('billing_interval', 16);
            $table->unsignedBigInteger('price_minor')->nullable();
            $table->json('feature_flags');
            $table->json('quota_limits');
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->unique(['plan_id', 'version_number'], 'spv_plan_version_unique');
            $table->unique(['plan_id', 'draft_slot'], 'spv_one_draft_unique');
            $table->unique(['plan_id', 'id'], 'spv_plan_id_unique');
            $table->index(['plan_id', 'status'], 'spv_plan_status_index');
        });

        Schema::create('subscription_plan_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('plan_id')->constrained('subscription_plans')->restrictOnDelete();
            $table->unsignedBigInteger('version_id');
            $table->foreign(['plan_id', 'version_id'], 'spe_plan_version_fk')
                ->references(['plan_id', 'id'])->on('subscription_plan_versions')->restrictOnDelete();
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $table->string('action', 16);
            $table->unsignedInteger('edit_revision');
            $table->string('reason', 250);
            $table->json('before_snapshot')->nullable();
            $table->json('after_snapshot');
            $table->timestamp('created_at');
            $table->unique(['version_id', 'edit_revision'], 'spe_version_revision_unique');
            $table->index(['plan_id', 'id'], 'spe_plan_id_index');
        });
    }

    public function down(): void
    {
        // Development rollback only after backup; never roll this back after
        // dependent subscriptions have been provisioned.
        Schema::dropIfExists('subscription_plan_events');
        Schema::dropIfExists('subscription_plan_versions');
        Schema::dropIfExists('subscription_plans');
    }
};
