<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('inspection_questions', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('tenant_id')->constrained('tenants')->restrictOnDelete();
            $table->unique(['tenant_id','id']);
            $table->ulid('version_id'); $table->string('key',50); $table->string('label',255); $table->string('type',30); $table->unsignedInteger('position'); $table->boolean('is_required')->default(true); $table->json('config')->nullable();
            $table->foreign(['tenant_id','version_id'])->references(['tenant_id','id'])->on('inspection_template_versions')->restrictOnDelete();
            $table->unique(['tenant_id','version_id','key']); $table->unique(['tenant_id','version_id','position']);
            $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('inspection_questions'); }
};
