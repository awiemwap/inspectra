<?php
namespace App\Services;
use App\Models\{InspectionTask,InspectionExecution};
use App\Tenancy\{TenantContext,TenantPermissions};
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
final class CorrectiveFindingFoundation {
 public function synchronize(string $taskId): int {
  app(TenantPermissions::class)->authorize('inspections.verify');
  return DB::transaction(function()use($taskId){
   $tenant=app(TenantContext::class)->id();
   $task=InspectionTask::query()->lockForUpdate()->findOrFail($taskId);
   $e=InspectionExecution::query()->where('task_id',$taskId)->lockForUpdate()->firstOrFail();
   abort_unless($task->status==='completed'&&$e->status==='completed',409);
   $s=DB::table('inspection_submissions')->where('tenant_id',$tenant)->where('execution_id',$e->id)->orderByDesc('revision')->first();
   abort_unless($s,409);
   $r=DB::table('inspection_reviews')->where('tenant_id',$tenant)->where('submission_id',$s->id)->where('decision','approve')->first();
   abort_unless($r,409);
   $count=0;
   foreach(DB::table('inspection_findings')->where('tenant_id',$tenant)->where('submission_id',$s->id)->get() as $f){
    $key=['tenant_id'=>$tenant,'submission_id'=>$s->id,'question_id'=>$f->question_id];
    if(DB::table('corrective_findings')->where($key)->exists())continue;
    DB::table('corrective_findings')->insert($key+['id'=>(string)Str::ulid(),'status'=>'open','severity'=>'unclassified','opened_at'=>$r->reviewed_at,'created_at'=>now('UTC'),'updated_at'=>now('UTC')]);$count++;
   }
   return $count;
  },3);
 }
}
