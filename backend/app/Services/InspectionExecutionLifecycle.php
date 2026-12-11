<?php
namespace App\Services;
use App\Models\{InspectionTask,InspectionExecution,TenantMembership,InspectionTemplateVersion};
use App\Enums\{TenantRole,MembershipStatus};
use App\Tenancy\{TenantContext,TenantPermissions};
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
final class InspectionExecutionLifecycle {
 public function canOpen(InspectionTask $task): bool {
  if (!app(TenantPermissions::class)->allows('inspections.perform') || !auth()->id()) return false;
  return $task->tenant_id===app(TenantContext::class)->id() && (int)$task->assigned_user_id===(int)auth()->id() && in_array($task->status,['pending','in_progress'],true) && TenantMembership::query()->where('tenant_id',$task->tenant_id)->where('user_id',auth()->id())->where('role',TenantRole::Inspector->value)->where('status',MembershipStatus::Active->value)->exists();
 }
 public function start(string $id, array $sample = [], string $qr = ''): InspectionExecution {
  app(TenantPermissions::class)->authorize('inspections.perform');
   $result = DB::transaction(function() use($id,$sample,$qr) {
   $tenant=app(TenantContext::class)->id();
   $task=InspectionTask::query()->lockForUpdate()->findOrFail($id);
   abort_unless($this->canOpen($task),403);
   abort_unless(TenantMembership::query()->where('tenant_id',$tenant)->where('user_id',auth()->id())->where('role',TenantRole::Inspector->value)->where('status',MembershipStatus::Active->value)->lockForUpdate()->first(),403);
   $event=app(InspectionLocationValidation::class)->record($id,$task->status==='pending'?'start':'resume',$sample);
   if ($event->validation_result !== 'allowed') return $event;
   if ($reason=app(InspectionQrVerification::class)->record($task,$qr)) return $reason;
   $existing=InspectionExecution::query()->where('task_id',$id)->first();
   if ($task->status==='in_progress') { abort_unless($existing && $existing->status==='in_progress' && (int)$existing->inspector_id===(int)auth()->id() && $existing->version_id===$task->version_id,409); return $existing; }
   abort_if($existing,409);
   $version=InspectionTemplateVersion::query()->lockForUpdate()->findOrFail($task->version_id);
   abort_unless(in_array($version->status,['published','archived'],true) && $version->published_at,409);
   $questions=$version->questions()->get(); abort_if($questions->isEmpty(),409);
   $snapshot=['version_id'=>$version->id,'version'=>$version->version,'title'=>$version->title,'instructions'=>$version->instructions,'questions'=>$questions->map(fn($q)=>$q->only(['id','key','label','type','position','is_required','config']))->values()->all()];
   $executionId=(string)Str::ulid(); $now=now('UTC')->format('Y-m-d H:i:s');
   // Deliberate narrow write boundary: ordinary model writes remain disabled.
   DB::table('inspection_executions')->insert(['id'=>$executionId,'tenant_id'=>$tenant,'task_id'=>$id,'version_id'=>$version->id,'inspector_id'=>auth()->id(),'status'=>'in_progress','template_snapshot'=>json_encode($snapshot,JSON_THROW_ON_ERROR),'started_at'=>$now,'created_at'=>$now,'updated_at'=>$now]);
   abort_unless(DB::table('inspection_tasks')->where('tenant_id',$tenant)->where('id',$id)->where('status','pending')->where('assigned_user_id',auth()->id())->update(['status'=>'in_progress','updated_at'=>$now])===1,409);
   return InspectionExecution::query()->findOrFail($executionId);
  },3);
  if ($result instanceof \App\Models\InspectionLocationEvent) throw \Illuminate\Validation\ValidationException::withMessages(['location'=>$result->rejection_reason]);
  if (is_string($result)) throw \Illuminate\Validation\ValidationException::withMessages(['qr'=>$result]);
  return $result;
 }
}
