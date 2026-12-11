<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
 Schema::table('work_order_items',fn(Blueprint $t)=>$t->unsignedInteger('attempt')->default(1));
 Schema::table('work_order_evidence',fn(Blueprint $t)=>$t->unsignedInteger('attempt')->default(1));
 Schema::create('work_order_reviews',function(Blueprint $t){$t->ulid('id')->primary();$t->foreignUlid('tenant_id')->constrained('tenants')->restrictOnDelete();$t->ulid('work_order_id');$t->ulid('item_id');$t->unsignedInteger('attempt');$t->foreignId('reviewer_id')->constrained('users')->restrictOnDelete();$t->string('decision',20);$t->text('notes');$t->json('manifest');$t->dateTime('created_at');$t->unique(['tenant_id','item_id','attempt'],'wor_attempt_unique');$t->foreign(['tenant_id','work_order_id','item_id'],'wor_item_fk')->references(['tenant_id','work_order_id','id'])->on('work_order_items')->restrictOnDelete();});
 }
 public function down(): void {Schema::dropIfExists('work_order_reviews');Schema::table('work_order_evidence',fn(Blueprint $t)=>$t->dropColumn('attempt'));Schema::table('work_order_items',fn(Blueprint $t)=>$t->dropColumn('attempt'));}
};
