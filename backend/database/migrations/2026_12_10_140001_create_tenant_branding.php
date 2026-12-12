<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::create('tenant_ui_settings',function(Blueprint $t){$t->foreignUlid('tenant_id')->primary()->constrained('tenants')->restrictOnDelete();$t->json('settings');$t->unsignedBigInteger('revision');$t->timestamps();});
  Schema::create('tenant_branding',function(Blueprint $t){$t->foreignUlid('tenant_id')->primary()->constrained('tenants')->restrictOnDelete();$t->json('settings');$t->timestamps();});
  Schema::create('tenant_branding_events',function(Blueprint $t){$t->id();$t->foreignUlid('tenant_id')->constrained('tenants')->restrictOnDelete();$t->foreignId('actor_id')->constrained('users')->restrictOnDelete();$t->unsignedBigInteger('revision');$t->json('previous_settings');$t->json('new_settings');$t->timestamp('created_at');$t->unique(['tenant_id','revision']);});
 }
 public function down(): void {Schema::dropIfExists('tenant_branding_events');Schema::dropIfExists('tenant_branding');Schema::dropIfExists('tenant_ui_settings');}
};
