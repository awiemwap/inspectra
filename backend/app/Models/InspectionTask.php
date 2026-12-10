<?php
namespace App\Models;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Relations\{BelongsTo,HasMany};
class InspectionTask extends Model {
 use HasUlids, BelongsToTenant;
 protected $fillable=['schedule_id','asset_id','version_id','due_at'];
 protected $attributes=['status'=>'pending','source'=>'automatic','priority'=>'normal'];
 protected function casts(): array { return ['due_at'=>'immutable_datetime']; }
 protected static function booted(): void {
 static::deleting(function(self $task) { abort(403, 'Inspection tasks must be retained.'); });
 static::saving(function(self $task) {
 app(\App\Tenancy\TenantPermissions::class)->authorize('schedules.manage');
 if ($task->exists) { $fresh=self::query()->findOrFail($task->getKey()); abort_unless($fresh->status==='pending' || ($fresh->status==='cancelled' && !$task->isDirty()),403); }
 validator($task->getAttributes(), ['priority'=>'required|in:low,normal,high,urgent','instructions'=>'nullable|string|max:2000'])->validate();
 if ($task->isDirty('assigned_user_id') && $task->assigned_user_id!==null) {
  abort_unless($task->status==='pending',403);
  if (!app(\App\Services\AutomaticInspectionAssignment::class)->activeInspector((int)$task->assigned_user_id)) throw \Illuminate\Validation\ValidationException::withMessages(['assigned_user_id'=>'Select an active inspector in this tenant.']);
 }
 if ($task->exists && $task->getRawOriginal('status')==='cancelled' && $task->isDirty()) abort(403, 'Cancelled tasks are immutable.');
 if (!$task->exists || $task->isDirty('status')) {
  if ($task->status==='cancelled') {
   abort_unless((int)$task->cancelled_by===(int)auth()->id(),403);
   validator($task->getAttributes(),['cancellation_reason'=>'required|string|max:1000','cancelled_at'=>'required|date'])->validate();
  } else abort_if($task->cancelled_by!==null || $task->cancelled_at!==null || $task->cancellation_reason!==null,403);
 } elseif ($task->isDirty(['cancelled_by','cancelled_at','cancellation_reason'])) abort(403);

 if ($task->exists) { abort_if($task->isDirty(['schedule_id','asset_id','version_id','due_at','source','created_by']),403); if ($task->isDirty('status')) abort_unless($task->getRawOriginal('status')==='pending' && $task->status==='cancelled' && $task->cancelled_by && $task->cancelled_at && $task->cancellation_reason,403); return; }
 abort_unless($task->status==='pending' && $task->due_at!==null,403);
 if ($task->source==='manual') { app(\App\Tenancy\TenantPermissions::class)->authorize('schedules.manage'); abort_unless($task->created_by===auth()->id(),403); } else { abort_unless($task->source==='automatic' && $task->schedule_id!==null,403); }
 if ($task->schedule_id===null) { $asset=Asset::query()->findOrFail($task->asset_id); abort_unless($asset->is_active && InspectionAssignment::query()->where('asset_type_id',$asset->asset_type_id)->where('version_id',$task->version_id)->where('is_active',true)->whereHas('assetType',fn($q)=>$q->where('is_active',true))->whereHas('version',fn($q)=>$q->where('status','published'))->exists(),403); return; }
 $s=InspectionSchedule::query()->with(['assignment.version','assignment.assetType'])->findOrFail($task->schedule_id);
 $a=Asset::query()->findOrFail($task->asset_id);
 abort_unless($s->is_active && $a->is_active && $s->assignment?->is_active && $s->assignment?->assetType?->is_active && $s->assignment?->version?->status==='published' && $a->asset_type_id===$s->assignment?->asset_type_id && $task->version_id===$s->assignment?->version_id && ScheduleAsset::query()->where('schedule_id',$s->id)->where('asset_id',$a->id)->exists(),403);
 }); }
 public function inspector(): BelongsTo { return $this->belongsTo(User::class,'assigned_user_id'); }
 public function schedule(): BelongsTo { return $this->belongsTo(InspectionSchedule::class,'schedule_id'); }
 public function asset(): BelongsTo { return $this->belongsTo(Asset::class); }
 public function version(): BelongsTo { return $this->belongsTo(InspectionTemplateVersion::class,'version_id'); }
}
