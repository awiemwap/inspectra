<?php
namespace App\Models;
use App\Models\Concerns\BelongsToTenant;
use App\Tenancy\{TenantContext,TenantPermissions};
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Support\Facades\Validator;
class LocationGeofence extends Model {
 use HasUlids, BelongsToTenant;
 protected $fillable=['site_id','building_id','area_id','asset_id','latitude','longitude','radius_meters','max_accuracy_meters','is_active'];
 protected $attributes=['is_active'=>true];
 protected function casts(): array { return ['latitude'=>'float','longitude'=>'float','radius_meters'=>'integer','max_accuracy_meters'=>'integer','is_active'=>'boolean']; }
 protected static function booted(): void {
  static::saving(function(self $g) {
   app(TenantPermissions::class)->authorize('assets.manage');
   $targets=['site_id'=>Site::class,'building_id'=>Building::class,'area_id'=>Area::class,'asset_id'=>Asset::class];
   $count=0;
   foreach($targets as $key=>$model) { if($g->$key!==null) { $count++; abort_unless($model::query()->whereKey($g->$key)->exists(),422,'Invalid geofence target.'); } }
   abort_unless($count===1,422,'Choose exactly one geofence target.');
   if($g->exists) foreach($targets as $key=>$model) abort_if($g->isDirty($key),422,'Geofence target is immutable.');
   Validator::make($g->getAttributes(),['latitude'=>'required|numeric|between:-90,90','longitude'=>'required|numeric|between:-180,180','radius_meters'=>'required|integer|between:1,10000','max_accuracy_meters'=>'required|integer|between:1,1000','is_active'=>'required|boolean'])->validate();
  });
  static::deleting(fn()=>abort(403,'Disable geofence instead.'));
 }
}
