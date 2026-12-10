<?php
namespace App\Services;
use App\Models\{InspectionTask,InspectionSchedule,InspectionAssignment,Asset};
use App\Tenancy\TenantPermissions;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use DateTimeImmutable;
use DateTimeZone;
final class ManualInspectionTasks {
 private function authorize(): void { app(TenantPermissions::class)->authorize('schedules.manage'); }
 private function metadata(array $data): array { return validator($data,['priority'=>'required|in:low,normal,high,urgent','instructions'=>'nullable|string|max:2000'])->validate(); }
 public function create(array $data): InspectionTask {
  $this->authorize();
  $d=validator($data,['schedule_id'=>'nullable|string','asset_id'=>'required|string','assignment_id'=>'nullable|string','due_date'=>'required|date_format:Y-m-d','assigned_user_id'=>'nullable|integer'])->validate();
  $meta=$this->metadata($data);
  return DB::transaction(function()use($d,$meta){
   $this->authorize(); $s=null;
   if (!empty($d['schedule_id'])) { $s=InspectionSchedule::query()->lockForUpdate()->findOrFail($d['schedule_id']); $assignment=InspectionAssignment::query()->lockForUpdate()->findOrFail($s->inspection_assignment_id); }
   else { $assignment=InspectionAssignment::query()->lockForUpdate()->findOrFail($d['assignment_id']??''); }
   $asset=Asset::query()->lockForUpdate()->findOrFail($d['asset_id']);
   $zone=new DateTimeZone($s?->timezone ?? \App\Models\Tenant::query()->findOrFail(app(\App\Tenancy\TenantContext::class)->id())->timezone);
   $due=(new DateTimeImmutable($d['due_date'].' 00:00:00',$zone))->setTimezone(new DateTimeZone('UTC'));
   if($s){ $actual=app(InspectionRecurrence::class)->next($s,$due); if(!$actual || $actual!=$due) throw ValidationException::withMessages(['due_date'=>'Choose an exact scheduled occurrence.']); }
   $key=['schedule_id'=>$s?->id,'asset_id'=>$asset->id,'due_at'=>$due->format('Y-m-d H:i:s')];
   if(InspectionTask::query()->where($key)->when(!$s,fn($q)=>$q->where('version_id',$assignment->version_id))->exists()) throw ValidationException::withMessages(['due_date'=>'Task already exists.']);
   $task=new InspectionTask($key+['version_id'=>$assignment->version_id]); $task->source='manual'; $task->created_by=auth()->id(); $task->forceFill($meta); $task->saveOrFail();
   if(isset($d['assigned_user_id'])) return app(InspectionTaskAssignment::class)->assign($task->id,(int)$d['assigned_user_id']); return $task;
  },3);
 }
 public function edit(string $id,array $data): InspectionTask { $this->authorize(); $meta=$this->metadata($data); return DB::transaction(function()use($id,$meta){$this->authorize();$t=InspectionTask::query()->lockForUpdate()->findOrFail($id);abort_unless($t->status==='pending',403);$t->forceFill($meta)->saveOrFail();return $t;}); }
 public function cancel(string $id,string $reason): InspectionTask { $this->authorize(); validator(['reason'=>$reason],['reason'=>'required|string|max:1000'])->validate();return DB::transaction(function()use($id,$reason){$this->authorize();$t=InspectionTask::query()->lockForUpdate()->findOrFail($id);abort_unless($t->status==='pending',403);$t->forceFill(['status'=>'cancelled','cancelled_by'=>auth()->id(),'cancelled_at'=>now('UTC')->format('Y-m-d H:i:s'),'cancellation_reason'=>$reason])->saveOrFail();return $t;}); }
}
