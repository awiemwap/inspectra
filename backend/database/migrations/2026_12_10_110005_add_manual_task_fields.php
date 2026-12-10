<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void { Schema::table('inspection_tasks',function(Blueprint $t){
 $t->ulid('schedule_id')->nullable()->change();
 $t->string('source',20)->default('automatic'); $t->string('priority',20)->default('normal');
 $t->text('instructions')->nullable(); $t->foreignId('created_by')->nullable()->constrained('users')->restrictOnDelete();
 $t->foreignId('cancelled_by')->nullable()->constrained('users')->restrictOnDelete(); $t->dateTime('cancelled_at')->nullable(); $t->text('cancellation_reason')->nullable();
 }); }
 public function down(): void { throw new \RuntimeException('Manual task migration is forward-only; restore a backup to roll back.'); }
};
