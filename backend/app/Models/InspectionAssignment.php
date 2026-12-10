<?php
namespace App\Models;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class InspectionAssignment extends Model {
 use HasUlids, BelongsToTenant;
 protected $fillable=['asset_type_id','version_id','is_active'];
 protected $attributes=['is_active'=>true];
 protected function casts(): array { return ['is_active'=>'boolean']; }
 protected static function booted(): void {
 static::saving(function(self $a) {
 if($a->exists) abort_unless(!$a->isDirty(['asset_type_id','version_id']),403);
 if(!$a->exists || $a->is_active) {
 abort_unless(AssetType::query()->whereKey($a->asset_type_id)->where('is_active',true)->exists(),403);
 abort_unless(InspectionTemplateVersion::query()->whereKey($a->version_id)->where('status','published')->exists(),403);
 }
 });
 }
 public function assetType(): BelongsTo { return $this->belongsTo(AssetType::class); }
 public function version(): BelongsTo { return $this->belongsTo(InspectionTemplateVersion::class,'version_id'); }
}
