<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
 Schema::table('work_order_items',fn(Blueprint $t)=>$t->unique(['tenant_id','work_order_id','id'],'woi_event_unique'));
 Schema::create('work_order_item_events',function(Blueprint $t){$t->ulid('id')->primary();$t->foreignUlid('tenant_id')->constrained('tenants')->restrictOnDelete();$t->ulid('work_order_id');$t->ulid('item_id');$t->foreignId('actor_id')->constrained('users')->restrictOnDelete();$t->string('from_status',20);$t->string('to_status',20);$t->text('notes');$t->dateTime('created_at');$t->foreign(['tenant_id','work_order_id','item_id'],'woie_item_fk')->references(['tenant_id','work_order_id','id'])->on('work_order_items')->restrictOnDelete();});
 }
 public function down(): void {Schema::dropIfExists('work_order_item_events');Schema::table('work_order_items',fn(Blueprint $t)=>$t->dropUnique('woi_event_unique'));}
};
