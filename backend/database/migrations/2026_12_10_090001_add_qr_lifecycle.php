<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::table('asset_qr_identities',fn(Blueprint $t)=>$t->timestamp('revoked_at')->nullable());
  Schema::create('asset_qr_events',function(Blueprint $t){
   $t->ulid('id')->primary(); $t->foreignUlid('tenant_id')->constrained('tenants')->restrictOnDelete(); $t->ulid('asset_id');
   $t->foreign(['tenant_id','asset_id'])->references(['tenant_id','id'])->on('assets')->restrictOnDelete();
   $t->foreignId('user_id')->constrained('users')->restrictOnDelete(); $t->string('event',20); $t->string('previous_token_hash',64); $t->timestamp('created_at');
  });
 }
 public function down(): void { Schema::dropIfExists('asset_qr_events'); Schema::table('asset_qr_identities',fn(Blueprint $t)=>$t->dropColumn('revoked_at')); }
};
