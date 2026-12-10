<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void { Schema::table('inspection_tasks',function(Blueprint $t){ $t->foreignId('assigned_user_id')->nullable()->constrained('users')->restrictOnDelete(); $t->index(['tenant_id','assigned_user_id','due_at'],'it_inspector_due_idx'); }); }
 public function down(): void { Schema::table('inspection_tasks',function(Blueprint $t){ $t->dropIndex('it_inspector_due_idx'); $t->dropConstrainedForeignId('assigned_user_id'); }); }
};
