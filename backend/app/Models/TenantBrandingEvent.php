<?php
namespace App\Models;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
final class TenantBrandingEvent extends Model {
 use BelongsToTenant;
 protected $table='tenant_branding_events';
 protected $guarded=['*'];
 public $timestamps=false;
 protected static function booted(): void {static::saving(fn()=>abort(403));static::deleting(fn()=>abort(403));}
}
