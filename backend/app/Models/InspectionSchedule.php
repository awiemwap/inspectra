<?php
namespace App\Models;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Relations\{BelongsTo,HasMany};
class InspectionSchedule extends Model {
 use HasUlids, BelongsToTenant;
 protected $fillable=['inspection_assignment_id','code','name','frequency','interval','timezone','start_date','end_date','is_active'];
 protected $attributes=['interval'=>1,'is_active'=>true];
 protected function casts(): array { return ['interval'=>'integer','is_active'=>'boolean','start_date'=>'date:Y-m-d','end_date'=>'date:Y-m-d','next_run_at'=>'immutable_datetime']; }
 protected static function booted(): void {
 static::saving(function(self $s) {
 if ($s->isDirty('default_inspector_id') && $s->default_inspector_id!==null && !app(\App\Services\AutomaticInspectionAssignment::class)->activeInspector((int)$s->default_inspector_id)) throw \Illuminate\Validation\ValidationException::withMessages(['default_inspector_id'=>'Select an active inspector in this tenant.']);
 if ($s->exists) { abort_if($s->isDirty('inspection_assignment_id'),403); if ($s->isDirty(['frequency','interval','timezone','start_date','end_date'])) { $s->next_run_at=null; $s->generation_completed_at=null; } }
 validator(array_merge($s->getAttributes(), ['start_date'=>$s->start_date?->format('Y-m-d'),'end_date'=>$s->end_date?->format('Y-m-d')]),['code'=>'required|string|max:50','name'=>'required|string|max:150','frequency'=>'required|in:daily,weekly,monthly,quarterly,semiannual,annual,custom','interval'=>'required|integer|min:1|max:365','timezone'=>'required|timezone','start_date'=>'required|date_format:Y-m-d','end_date'=>'nullable|date_format:Y-m-d|after_or_equal:start_date'])->validate();
 if (!$s->exists || $s->is_active) {
 $a=InspectionAssignment::query()->with(['assetType','version'])->findOrFail($s->inspection_assignment_id);
 abort_unless($a->is_active && $a->assetType?->is_active && $a->version?->status==='published',403);
 }
 }); }
 public function defaultInspector(): BelongsTo { return $this->belongsTo(User::class,'default_inspector_id'); }
 public function assignment(): BelongsTo { return $this->belongsTo(InspectionAssignment::class,'inspection_assignment_id'); }
 public function scheduleAssets(): HasMany { return $this->hasMany(ScheduleAsset::class,'schedule_id'); }
 public function tasks(): HasMany { return $this->hasMany(InspectionTask::class,'schedule_id'); }
}
