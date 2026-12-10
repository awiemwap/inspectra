<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('inspection_templates', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('tenant_id')->constrained('tenants')->restrictOnDelete();
            $table->unique(['tenant_id','id']);
            $table->string('code',50); $table->string('name',150); $table->text('description')->nullable();
            $table->unique(['tenant_id','code']);
            $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('inspection_templates'); }
};
