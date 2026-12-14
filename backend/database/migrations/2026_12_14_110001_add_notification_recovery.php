<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('tenant_notifications',function (Blueprint $table) {
            $table->dateTime('mail_requeued_at')->nullable();
            $table->index(['tenant_id','user_id','id'],'tn_inbox_cursor');
        });
    }
    public function down(): void
    {
        Schema::table('tenant_notifications',function (Blueprint $table) {
            $table->dropIndex('tn_inbox_cursor');
            $table->dropColumn('mail_requeued_at');
        });
    }
};
