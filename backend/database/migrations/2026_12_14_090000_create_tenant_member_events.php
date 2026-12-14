<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void { Schema::create('tenant_member_events',function(Blueprint $t){$t->id();$t->foreignUlid('tenant_id')->constrained('tenants')->restrictOnDelete();$t->ulid('membership_id');$t->foreignId('actor_id')->constrained('users')->restrictOnDelete();$t->string('action',24);$t->json('before_snapshot')->nullable();$t->json('after_snapshot')->nullable();$t->timestamp('created_at');$t->index(['tenant_id','membership_id']);}); }
    public function down(): void {Schema::dropIfExists('tenant_member_events');}
};
