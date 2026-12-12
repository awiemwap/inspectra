<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  foreach (['user_ui_preferences','tenant_user_ui_preferences','tenant_user_ui_policies'] as $name) {
   Schema::create($name,function(Blueprint $t) use($name){
    $t->id();
    if($name !== 'user_ui_preferences') $t->foreignUlid('tenant_id')->constrained('tenants')->restrictOnDelete();
    if($name !== 'tenant_user_ui_policies') $t->foreignId('user_id')->constrained('users')->restrictOnDelete();
    $t->json('settings'); $t->unsignedBigInteger('revision'); $t->timestamps();
    $t->unique(match($name){'user_ui_preferences'=>['user_id'],'tenant_user_ui_policies'=>['tenant_id'],default=>['tenant_id','user_id']});
   });
   Schema::create($name.'_events',function(Blueprint $t) use($name){
    $t->id(); $t->foreignId('subject_id')->constrained($name)->restrictOnDelete();
    $t->foreignId('actor_id')->constrained('users')->restrictOnDelete();
    $t->unsignedBigInteger('revision'); $t->json('previous_settings'); $t->json('new_settings'); $t->timestamp('created_at');
    $t->unique(['subject_id','revision']);
   });
  }
 }
 public function down(): void {
  foreach(['tenant_user_ui_policies','tenant_user_ui_preferences','user_ui_preferences'] as $name){Schema::dropIfExists($name.'_events');Schema::dropIfExists($name);}
 }
};
