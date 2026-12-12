<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::create('tenant_branding_assets',function(Blueprint $t){$t->id();$t->foreignUlid('tenant_id')->constrained('tenants')->restrictOnDelete();$t->string('kind',16);$t->unsignedBigInteger('revision');$t->json('metadata')->nullable();$t->timestamps();$t->unique(['tenant_id','kind']);});
  Schema::create('tenant_branding_asset_events',function(Blueprint $t){$t->id();$t->foreignUlid('tenant_id')->constrained('tenants')->restrictOnDelete();$t->foreignId('actor_id')->constrained('users')->restrictOnDelete();$t->string('kind',16);$t->unsignedBigInteger('revision');$t->string('event',16);$t->json('previous_metadata')->nullable();$t->json('new_metadata')->nullable();$t->timestamp('created_at');$t->unique(['tenant_id','kind','revision'],'branding_asset_event_revision');});
 }
 public function down(): void {Schema::dropIfExists('tenant_branding_asset_events');Schema::dropIfExists('tenant_branding_assets');}
};
