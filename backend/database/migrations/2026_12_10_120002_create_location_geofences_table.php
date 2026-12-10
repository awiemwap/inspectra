<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::create('location_geofences', function(Blueprint $t) {
   $t->ulid('id')->primary(); $t->foreignUlid('tenant_id')->constrained('tenants')->restrictOnDelete();
   foreach (['site'=>'sites','building'=>'buildings','area'=>'areas','asset'=>'assets'] as $key=>$table) {
    $column=$key.'_id'; $t->ulid($column)->nullable();
    $t->foreign(['tenant_id',$column])->references(['tenant_id','id'])->on($table)->restrictOnDelete();
    $t->unique(['tenant_id',$column]);
   }
   $t->decimal('latitude',10,7); $t->decimal('longitude',10,7); $t->unsignedInteger('radius_meters'); $t->unsignedInteger('max_accuracy_meters'); $t->boolean('is_active')->default(true); $t->timestamps();
   $t->unique(['tenant_id','id']);
  });
 }
 public function down(): void { Schema::dropIfExists('location_geofences'); }
};
