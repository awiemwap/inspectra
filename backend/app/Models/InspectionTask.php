<?php
namespace App\Models;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Relations\{BelongsTo,HasMany};
class InspectionTask extends Model {
 use HasUlids, BelongsToTenant;
 protected $fillable=['schedule_id','asset_id','version_id','due_at'];
 protected $attributes=['status'=>'pending'];
 protected function casts(): array { return ['due_at'=>'immutable_datetime']; }
 protected static function booted(): void { static::saving(function(self $task) {
 if ($task->exists) { abort_if($task->isDirty(['schedule_id','asset_id','version_id','due_at','status']),403); return; }
 abort_unless($task->status==='pending' && $task->due_at!==null,403);
 $s=InspectionSchedule::query()->with(['assignment.version','assignment.assetType'])->findOrFail($task->schedule_id);
 $a=Asset::query()->findOrFail($task->asset_id);
 abort_unless($s->is_active && $a->is_active && $s->assignment?->is_active && $s->assignment?->assetType?->is_active && $s->assignment?->version?->status==='published' && $a->asset_type_id===$s->assignment?->asset_type_id && $task->version_id===$s->assignment?->version_id && ScheduleAsset::query()->where('schedule_id',$s->id)->where('asset_id',$a->id)->exists(),403);
 }); }
 public function schedule(): BelongsTo { return $this->belongsTo(InspectionSchedule::class,'schedule_id'); }
 public function asset(): BelongsTo { return $this->belongsTo(Asset::class); }
 public function version(): BelongsTo { return $this->belongsTo(InspectionTemplateVersion::class,'version_id'); }
}
