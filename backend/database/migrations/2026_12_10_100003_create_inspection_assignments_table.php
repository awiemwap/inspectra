<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void { Schema::create('inspection_assignments', function(Blueprint $t) {
 $t->ulid('id')->primary(); $t->foreignUlid('tenant_id')->constrained('tenants')->restrictOnDelete();
 $t->ulid('asset_type_id'); $t->ulid('version_id');
 $t->foreign(['tenant_id','asset_type_id'])->references(['tenant_id','id'])->on('asset_types')->restrictOnDelete();
 $t->foreign(['tenant_id','version_id'])->references(['tenant_id','id'])->on('inspection_template_versions')->restrictOnDelete();
 $t->unique(['tenant_id','id']); $t->unique(['tenant_id','asset_type_id','version_id']);
 $t->boolean('is_active')->default(true); $t->timestamps(); }); }
 public function down(): void { Schema::dropIfExists('inspection_assignments'); }
};
