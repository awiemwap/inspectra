<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('tenant_notifications', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('tenant_id')->constrained('tenants')->restrictOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->string('kind', 32);
            $table->string('subject_id', 26);
            $table->dateTime('due_at');
            $table->char('dedupe_key', 64);
            $table->dateTime('created_at');
            $table->dateTime('read_at')->nullable();
            $table->string('mail_state', 12);
            $table->unsignedTinyInteger('mail_attempts')->default(0);
            $table->dateTime('mail_next_at')->nullable();
            $table->dateTime('mail_sent_at')->nullable();
            $table->unique(['tenant_id', 'user_id', 'dedupe_key'], 'tn_dedupe');
            $table->index(['tenant_id', 'user_id', 'created_at'], 'tn_inbox');
            $table->index(['mail_state', 'mail_next_at', 'id'], 'tn_delivery');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenant_notifications');
    }
};
