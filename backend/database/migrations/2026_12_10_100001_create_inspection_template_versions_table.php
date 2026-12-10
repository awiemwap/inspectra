<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('inspection_template_versions', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('tenant_id')->constrained('tenants')->restrictOnDelete();
            $table->unique(['tenant_id','id']);
            $table->ulid('template_id'); $table->unsignedInteger('version'); $table->string('title',150); $table->text('instructions')->nullable(); $table->string('status',20)->default('draft'); $table->timestamp('published_at')->nullable();
            $table->foreign(['tenant_id','template_id'])->references(['tenant_id','id'])->on('inspection_templates')->restrictOnDelete();
            $table->unique(['tenant_id','template_id','version'],'itv_tenant_template_version_unique');
            $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('inspection_template_versions'); }
};
