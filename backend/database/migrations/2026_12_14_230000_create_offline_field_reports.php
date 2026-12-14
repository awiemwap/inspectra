<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('offline_field_reports', function(Blueprint $t) {
            $t->ulid('id')->primary();
            $t->foreignUlid('tenant_id')->constrained('tenants')->restrictOnDelete();
            $t->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $t->ulid('membership_id');
            $t->dateTime('membership_updated_at')->nullable();
            $t->uuid('request_id');
            $t->string('kind',16);
            $t->ulid('task_id')->nullable();
            $t->json('snapshot');
            $t->dateTime('issued_at');
            $t->dateTime('expires_at');
            $t->dateTime('sync_until');
            $t->string('status',20)->default('prepared');
            $t->char('payload_hash',64)->nullable();
            $t->longText('report')->nullable();
            $t->dateTime('received_at')->nullable();
            $t->unsignedBigInteger('photo_bytes')->default(0);
            $t->dateTime('photo_expires_at')->nullable();
            $t->dateTime('photo_deleted_at')->nullable();
            $t->foreignId('reviewed_by')->nullable()->constrained('users')->restrictOnDelete();
            $t->dateTime('reviewed_at')->nullable();
            $t->string('review_note',1000)->nullable();
            $t->unique(['tenant_id','user_id','request_id'],'ofr_request');
            $t->index(['tenant_id','user_id','status'],'ofr_user_status');
            $t->index(['tenant_id','status','received_at'],'ofr_review');
            $t->index(['photo_expires_at','id'],'ofr_photo_expiry');
        });
        Schema::create('offline_field_photo_hashes', function(Blueprint $t) {
            $t->ulid('tenant_id');
            $t->ulid('report_id');
            $t->char('source_hash',64);
            $t->primary(['tenant_id','source_hash'],'ofph_primary');
            $t->foreign('report_id')->references('id')->on('offline_field_reports')->restrictOnDelete();
        });
    }
    public function down(): void {
        Schema::dropIfExists('offline_field_photo_hashes');
        Schema::dropIfExists('offline_field_reports');
    }
};
