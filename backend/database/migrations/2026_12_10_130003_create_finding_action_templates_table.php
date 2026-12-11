<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void { Schema::create('finding_action_templates',function(Blueprint $t){
 $t->ulid('id')->primary();$t->foreignUlid('tenant_id')->constrained('tenants')->restrictOnDelete();$t->string('code',50);$t->string('name',150);$t->json('content');$t->boolean('is_active')->default(true);$t->unsignedInteger('revision')->default(1);$t->foreignId('updated_by')->constrained('users')->restrictOnDelete();$t->timestamps();$t->unique(['tenant_id','code']);}); }
 public function down(): void {Schema::dropIfExists('finding_action_templates');}
};
