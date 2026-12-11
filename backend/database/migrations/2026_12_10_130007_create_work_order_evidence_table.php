<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {Schema::create('work_order_evidence',function(Blueprint $t){$t->ulid('id')->primary();$t->foreignUlid('tenant_id')->constrained('tenants')->restrictOnDelete();$t->ulid('work_order_id');$t->ulid('item_id');$t->foreignId('actor_id')->constrained('users')->restrictOnDelete();$t->string('kind',10);$t->longText('data');$t->string('sha256',64);$t->unsignedInteger('bytes');$t->unsignedInteger('width');$t->unsignedInteger('height');$t->dateTime('created_at');$t->foreign(['tenant_id','work_order_id','item_id'],'woev_item_fk')->references(['tenant_id','work_order_id','id'])->on('work_order_items')->restrictOnDelete();$t->index(['tenant_id','work_order_id','item_id','kind'],'woev_lookup');});}
 public function down(): void {Schema::dropIfExists('work_order_evidence');}
};
