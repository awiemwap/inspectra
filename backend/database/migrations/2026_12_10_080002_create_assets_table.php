<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('assets', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('tenant_id')->constrained('tenants')->restrictOnDelete();
            $table->unique(['tenant_id', 'id']);
            $table->ulid('asset_type_id');
            $table->foreign(['tenant_id', 'asset_type_id'])->references(['tenant_id', 'id'])->on('asset_types')->restrictOnDelete();
            $table->ulid('area_id');
            $table->foreign(['tenant_id', 'area_id'])->references(['tenant_id', 'id'])->on('areas')->restrictOnDelete();
            $table->string('serial_number')->nullable();
            $table->json('attributes_data')->nullable();
            $table->string('code', 50);
            $table->string('name', 150);
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['tenant_id', 'code']);
        });
    }
    public function down(): void { Schema::dropIfExists('assets'); }
};
