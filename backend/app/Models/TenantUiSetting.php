<?php
namespace App\Models;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
final class TenantUiSetting extends Model {
 use BelongsToTenant;
 protected $table='tenant_ui_settings';
 protected $guarded=['*'];
 protected $primaryKey='tenant_id'; public $incrementing=false; protected $keyType='string';
 protected static function booted(): void {static::saving(fn()=>abort(403));static::deleting(fn()=>abort(403));}
}
