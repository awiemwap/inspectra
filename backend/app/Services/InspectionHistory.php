<?php
namespace App\Services;
use App\Models\{InspectionTask,InspectionExecution,InspectionAnswer};
use App\Tenancy\{TenantContext,TenantPermissions};
use Illuminate\Support\Facades\DB;
final class InspectionHistory {
 public function tasks(): \Illuminate\Database\Eloquent\Builder {
  return app(InspectionTaskAssignment::class)->visible(InspectionTask::query())->whereExists(function($q){$q->selectRaw('1')->from('inspection_executions as he')->join('inspection_submissions as hs',function($j){$j->on('hs.execution_id','=','he.id')->on('hs.tenant_id','=','he.tenant_id');})->whereColumn('he.task_id','inspection_tasks.id')->whereColumn('he.tenant_id','inspection_tasks.tenant_id');});
 }
 public function detail(string $taskId): array {
  $task=$this->tasks()->with(['asset','inspector'])->findOrFail($taskId);
  $tenant=app(TenantContext::class)->id();
  $e=InspectionExecution::query()->where('task_id',$taskId)->firstOrFail();
  $rows=DB::table('inspection_submissions')->where('tenant_id',$tenant)->where('execution_id',$e->id)->orderByDesc('revision')->get();
  $current=InspectionAnswer::query()->where('execution_id',$e->id)->get()->keyBy('question_id');
  $revisions=[];
  foreach($rows as $s){
   $answers=json_decode($s->answer_manifest,true,512,JSON_THROW_ON_ERROR);$images=[];$removed=[];
   foreach($e->template_snapshot['questions'] as $q){
    if(!in_array($q['type'],['photo','signature'],true))continue;
    $v=$answers[$q['id']]??null;$c=$current->get($q['id'])?->value;
    if(is_array($v)&&is_array($c)&&is_string($v['sha256']??null)&&is_string($c['sha256']??null)&&hash_equals($v['sha256'],$c['sha256'])&&!isset($c['data'])&&isset($c['photo_deleted_at']))$removed[$q['id']]=true;
    if(!is_array($v)||!is_array($c)||!is_string($v['sha256']??null)||!is_string($c['data']??null)||($c['mime']??null)!=='image/jpeg')continue;
    $raw=base64_decode($c['data'],true);
    if($raw!==false&&hash_equals($v['sha256'],hash('sha256',$raw)))$images[$q['id']]=$c['data'];
   }
   $review=DB::table('inspection_reviews')->where('tenant_id',$tenant)->where('submission_id',$s->id)->first();
   $revisions[]=['submission'=>$s,'summary'=>json_decode($s->summary,true,512,JSON_THROW_ON_ERROR),'answers'=>$answers,'images'=>$images,'removed'=>$removed,'review'=>$review,'findings'=>DB::table('inspection_findings')->where('tenant_id',$tenant)->where('submission_id',$s->id)->get()->map(fn($f)=>json_decode($f->detail,true,512,JSON_THROW_ON_ERROR))->all()];
  }
  $audit=app(TenantPermissions::class)->allows('inspections.verify', 'read');
  $locations=$audit?DB::table('inspection_location_events')->where('tenant_id',$tenant)->where('task_id',$taskId)->orderByDesc('received_at')->limit(100)->get(['event_type','validation_result','rejection_reason','distance_meters','accuracy_meters','received_at']):collect();
  $qr=$audit?DB::table('inspection_qr_events')->where('tenant_id',$tenant)->where('task_id',$taskId)->orderByDesc('received_at')->limit(100)->get(['event_type','policy','result','reason','received_at']):collect();
  $trend=DB::table('inspection_submissions as s')->join('inspection_executions as e',function($j){$j->on('e.id','=','s.execution_id')->on('e.tenant_id','=','s.tenant_id');})->join('inspection_reviews as r',function($j){$j->on('r.submission_id','=','s.id')->on('r.tenant_id','=','s.tenant_id');})->where('s.tenant_id',$tenant)->whereIn('e.task_id',$this->tasks()->where('asset_id',$task->asset_id)->select('inspection_tasks.id'))->where('r.decision','approve')->orderByDesc('s.submitted_at')->limit(30)->get(['s.submitted_at','s.summary'])->map(fn($x)=>['date'=>$x->submitted_at,'score'=>json_decode($x->summary,true,512,JSON_THROW_ON_ERROR)['score']??null])->reverse()->values();
  return compact('task','e','revisions','locations','qr','trend','audit');
 }
}
