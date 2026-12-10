<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('asset_qr_identities', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('tenant_id')->constrained('tenants')->restrictOnDelete();
            $table->ulid('asset_id');
            $table->foreign(['tenant_id','asset_id'])->references(['tenant_id','id'])->on('assets')->restrictOnDelete();
            $table->unique(['tenant_id','asset_id']);
            $table->string('token',64)->unique();
            $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('asset_qr_identities'); }
};
