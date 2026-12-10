<?php
namespace App\Models;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
class InspectionLocationEvent extends Model {
 use HasUlids, BelongsToTenant;
 public $timestamps=false;
 protected $guarded=['*'];
 protected function casts(): array { return ['geofence_snapshot'=>'array','is_mock_location'=>'boolean','captured_at'=>'immutable_datetime','received_at'=>'immutable_datetime','latitude'=>'float','longitude'=>'float','accuracy_meters'=>'float','distance_meters'=>'float']; }
 protected static function booted(): void { static::saving(fn()=>abort(403,'Location events are append-only.')); static::deleting(fn()=>abort(403,'Location events are append-only.')); }
}
