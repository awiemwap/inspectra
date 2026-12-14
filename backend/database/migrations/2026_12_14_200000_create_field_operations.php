<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('tenant_field_settings', function(Blueprint $t) {
            $t->foreignUlid('tenant_id')->primary()->constrained('tenants')->restrictOnDelete();
            $t->boolean('patrol_enabled')->default(false);
            $t->json('checkpoints');
            $t->unsignedInteger('min_minutes')->default(10);
            $t->unsignedInteger('max_minutes')->default(60);
            $t->unsignedInteger('min_gap_seconds')->default(30);
            $t->boolean('patrol_photo')->default(false);
            $t->unsignedInteger('photo_days')->default(90);
            $t->string('announcement',250)->default('');
            $t->boolean('announcement_enabled')->default(false);
            $t->unsignedInteger('revision')->default(0);
            $t->foreignId('updated_by')->nullable()->constrained('users')->restrictOnDelete();
            $t->dateTime('updated_at')->nullable();
        });
        Schema::create('safety_patrols', function(Blueprint $t) {
            $t->ulid('id')->primary();
            $t->foreignUlid('tenant_id')->constrained('tenants')->restrictOnDelete();
            $t->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $t->string('status',16);
            $t->json('snapshot');
            $t->unsignedSmallInteger('position')->default(0);
            $t->dateTime('started_at');
            $t->dateTime('earliest_finish_at');
            $t->dateTime('deadline_at');
            $t->dateTime('last_check_at')->nullable();
            $t->dateTime('finished_at')->nullable();
            $t->char('challenge_hash',64)->nullable();
            $t->ulid('challenge_token_id')->nullable();
            $t->dateTime('challenge_expires_at')->nullable();
            $t->dateTime('challenge_issued_at')->nullable();
            $t->unique(['tenant_id','id'],'sp_tenant_id');
            $t->index(['tenant_id','user_id','status'],'sp_user_status');
        });
        Schema::create('safety_patrol_checks', function(Blueprint $t) {
            $t->ulid('id')->primary();
            $t->foreignUlid('tenant_id')->constrained('tenants')->restrictOnDelete();
            $t->ulid('patrol_id');
            $t->ulid('asset_id');
            $t->unsignedSmallInteger('position');
            $t->dateTime('captured_at');
            $t->dateTime('received_at');
            $t->decimal('latitude',10,7);
            $t->decimal('longitude',10,7);
            $t->decimal('accuracy_meters',10,2);
            $t->decimal('distance_meters',10,2);
            $t->char('source_hash',64)->nullable();
            $t->char('photo_hash',64)->nullable();
            $t->unsignedInteger('photo_bytes')->default(0);
            $t->unsignedInteger('photo_original_bytes')->default(0);
            // Base64 image stored transactionally, no public file path.
            $t->mediumText('photo_data')->nullable();
            $t->dateTime('photo_expires_at')->nullable();
            $t->dateTime('photo_deleted_at')->nullable();
            $t->foreign(['tenant_id','patrol_id'],'spc_patrol_fk')->references(['tenant_id','id'])->on('safety_patrols')->restrictOnDelete();
            $t->foreign(['tenant_id','asset_id'],'spc_asset_fk')->references(['tenant_id','id'])->on('assets')->restrictOnDelete();
            $t->unique(['patrol_id','position'],'spc_position');
            $t->unique(['tenant_id','source_hash'],'spc_source_hash');
            $t->index(['photo_expires_at','id'],'spc_photo_expiry');
        });
        Schema::table('inspection_answers', function(Blueprint $t) {
            $t->dateTime('mobile_photo_expires_at')->nullable();
            $t->index(['mobile_photo_expires_at','id'],'ia_mobile_photo_expiry');
        });
        Schema::create('mobile_push_devices', function(Blueprint $t) {
            $t->ulid('token_id')->primary();
            $t->ulid('tenant_id');
            $t->char('registration_hash',64)->unique();
            $t->text('registration_cipher');
            $t->dateTime('updated_at');
            $t->foreign(['tenant_id','token_id'],'mpd_token_fk')->references(['tenant_id','id'])->on('mobile_api_tokens')->cascadeOnDelete();
        });
        Schema::create('mobile_push_deliveries', function(Blueprint $t) {
            $t->ulid('id')->primary();
            $t->foreignUlid('notification_id')->constrained('tenant_notifications')->cascadeOnDelete();
            $t->ulid('token_id');
            $t->string('state',12)->default('pending');
            $t->unsignedTinyInteger('attempts')->default(0);
            $t->dateTime('next_at')->nullable();
            $t->dateTime('created_at');
            $t->unique(['notification_id','token_id'],'mpdel_unique');
            $t->foreign('token_id')->references('id')->on('mobile_api_tokens')->cascadeOnDelete();
            $t->index(['state','next_at','id'],'mpdel_due');
        });
    }
    public function down(): void {
        Schema::dropIfExists('mobile_push_deliveries');
        Schema::dropIfExists('mobile_push_devices');
        Schema::table('inspection_answers',function(Blueprint $t){$t->dropIndex('ia_mobile_photo_expiry');$t->dropColumn('mobile_photo_expires_at');});
        Schema::dropIfExists('safety_patrol_checks');
        Schema::dropIfExists('safety_patrols');
        Schema::dropIfExists('tenant_field_settings');
    }
};
