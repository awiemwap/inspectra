<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('tenant_member_invitations', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('tenant_id')->constrained('tenants')->restrictOnDelete();
            $table->foreignId('issued_by')->constrained('users')->restrictOnDelete();
            $table->string('email', 254);
            $table->string('role', 20);
            $table->char('token_hash', 64)->unique();
            $table->string('status', 12)->default('pending');
            $table->dateTime('expires_at');
            $table->dateTime('created_at');
            $table->dateTime('last_attempt_at');
            $table->string('mail_state', 12)->default('pending');
            $table->dateTime('accepted_at')->nullable();
            $table->foreignId('accepted_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->dateTime('cancelled_at')->nullable();
            $table->index(['tenant_id','status','expires_at'], 'tmi_seats');
            $table->index(['tenant_id','email','status'], 'tmi_address');
        });
    }

    public function down(): void { Schema::dropIfExists('tenant_member_invitations'); }
};
