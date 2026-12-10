<?php
namespace App\Models;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Relations\{BelongsTo,HasMany};
class ScheduleAsset extends Model {
 use HasUlids, BelongsToTenant;
 protected $fillable=['schedule_id','asset_id'];
 protected static function booted(): void { static::saving(function(self $link) {
 abort_if($link->exists && $link->isDirty(['schedule_id','asset_id']),403);
 $s=InspectionSchedule::query()->with('assignment')->findOrFail($link->schedule_id);
 $a=Asset::query()->findOrFail($link->asset_id);
 abort_unless($s->is_active && $a->is_active && $s->assignment?->is_active && $a->asset_type_id===$s->assignment?->asset_type_id,403);
 }); }
 public function schedule(): BelongsTo { return $this->belongsTo(InspectionSchedule::class,'schedule_id'); }
 public function asset(): BelongsTo { return $this->belongsTo(Asset::class); }
}
