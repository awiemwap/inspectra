<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::table('asset_qr_identities', fn (Blueprint $table) => $table->boolean('public_enabled')->default(false));
    }
    public function down(): void {
        Schema::table('asset_qr_identities', fn (Blueprint $table) => $table->dropColumn('public_enabled'));
    }
};
