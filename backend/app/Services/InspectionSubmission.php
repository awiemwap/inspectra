<?php
namespace App\Services;
use App\Models\{InspectionExecution,InspectionTask};
use App\Tenancy\{TenantContext,TenantPermissions};
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
final class InspectionSubmission {
 private function invalid(string $key,string $message): never {throw ValidationException::withMessages([$key=>$message]);}
 private function json(array $v): string {return json_encode($v,JSON_THROW_ON_ERROR);}
 public function submit(string $id,array $sample,string $qr): void {
  $result=DB::transaction(function()use($id,$sample,$qr){
   $draft=app(InspectionDraft::class);$e=$draft->authorized($id);
   $task=InspectionTask::query()->lockForUpdate()->findOrFail($e->task_id);
   InspectionExecution::query()->lockForUpdate()->findOrFail($id);$e=$draft->authorized($id);
   $saved=$draft->load($id);$summary=$draft->evaluate($e->template_snapshot,$saved);
   if($summary['missing'])$this->invalid('submission','Complete all required questions and save draft first.');
   foreach($e->template_snapshot['questions'] as $q){
    if(!in_array($q['type'],['photo','signature'],true))continue;
    $v=$saved[$q['id']]??null;if($v===null)continue;
    $raw=is_array($v)&&is_string($v['data']??null)?base64_decode($v['data'],true):false;
    if(!$raw||strlen($raw)>1000000||($v['kind']??null)!==$q['type']||($v['mime']??null)!=='image/jpeg'||($v['bytes']??null)!==strlen($raw)||($v['inspector_id']??null)!==(int)$e->inspector_id||!is_string($v['sha256']??null)||!hash_equals($v['sha256'],hash('sha256',$raw)))$this->invalid('submission','Evidence integrity check failed.');
   }
   $event=app(InspectionLocationValidation::class)->record($task->id,'submit',$sample);
   if($event->validation_result!=='allowed')return ['location',$event->rejection_reason];
   if($reason=app(InspectionQrVerification::class)->record($task,$qr,true))return ['qr',$reason];
   $tenant=$e->tenant_id;$sid=(string)Str::ulid();$now=now('UTC');
   $revision=1+(int)DB::table('inspection_submissions')->where('tenant_id',$tenant)->where('execution_id',$id)->max('revision');
   $manifest=[];foreach($summary['values'] as $qid=>$value){if(is_array($value)&&isset($value['data']))unset($value['data']);$manifest[$qid]=$value;}
   $findings=$summary['findings'];unset($summary['values'],$summary['findings']);
   DB::table('inspection_submissions')->insert(['id'=>$sid,'tenant_id'=>$tenant,'execution_id'=>$id,'revision'=>$revision,'inspector_id'=>auth()->id(),'summary'=>$this->json($summary),'answer_manifest'=>$this->json($manifest),'submitted_at'=>$now]);
   foreach($findings as $f)DB::table('inspection_findings')->insert(['id'=>(string)Str::ulid(),'tenant_id'=>$tenant,'submission_id'=>$sid,'question_id'=>$f['question_id'],'detail'=>$this->json($f)]);
   $this->transition($task,$e,'in_progress','submitted',['submitted_at'=>$now]);return null;
  },3);
  if($result)$this->invalid($result[0],$result[1]);
  $api=app(\App\Services\Api\ApiContext::class);
  if ($api->active()) $api->forgetGrant($id); else session()->forget('inspectra.checklist.'.$id);
 }
 private function transition($task,$e,string $from,string $to,array $extra=[]): void {
  foreach(['inspection_tasks'=>$task->id,'inspection_executions'=>$e->id] as $table=>$id){$fields=['status'=>$to,'updated_at'=>now('UTC')];if($table==='inspection_executions')$fields+=$extra;abort_unless(DB::table($table)->where('tenant_id',$e->tenant_id)->where('id',$id)->where('status',$from)->update($fields)===1,409);}
 }
 public function reviewData(string $taskId): array {
  app(TenantPermissions::class)->authorize('inspections.verify');$task=InspectionTask::query()->findOrFail($taskId);
  $e=InspectionExecution::query()->where('task_id',$taskId)->firstOrFail();abort_if((int)$e->inspector_id===(int)auth()->id(),403);
  abort_unless($task->status==='submitted'&&$e->status==='submitted',409);
  $s=DB::table('inspection_submissions')->where('tenant_id',$e->tenant_id)->where('execution_id',$e->id)->orderByDesc('revision')->first();abort_unless($s,409);
  return ['submission'=>$s,'summary'=>json_decode($s->summary,true,512,JSON_THROW_ON_ERROR),'answers'=>json_decode($s->answer_manifest,true,512,JSON_THROW_ON_ERROR),'snapshot'=>$e->template_snapshot,'evidence'=>$this->verifiedEvidence($e,$s),'findings'=>DB::table('inspection_findings')->where('tenant_id',$e->tenant_id)->where('submission_id',$s->id)->get()->map(fn($f)=>json_decode($f->detail,true,512,JSON_THROW_ON_ERROR))->all()];
 }
 private function verifiedEvidence(InspectionExecution $e,object $submission): array {
  $manifest=json_decode($submission->answer_manifest,true,512,JSON_THROW_ON_ERROR);
  $current=\App\Models\InspectionAnswer::query()->where('execution_id',$e->id)->get()->keyBy('question_id');$result=[];
  foreach($e->template_snapshot['questions'] as $q){
   if(!in_array($q['type'],['photo','signature'],true))continue;
   $v=$manifest[$q['id']]??null;if($v===null)continue;
   $c=$current->get($q['id'])?->value;
   $raw=is_array($c)&&is_string($c['data']??null)?base64_decode($c['data'],true):false;
   if(!$raw||!is_array($v)||!is_string($v['sha256']??null)||($c['mime']??null)!=='image/jpeg'||($c['kind']??null)!==$q['type']||($c['inspector_id']??null)!==(int)$e->inspector_id||!hash_equals($v['sha256'],hash('sha256',$raw)))$this->invalid('evidence','Submitted evidence integrity check failed.');
   $result[$q['id']]=$c;
  }
  return $result;
 }
 public function review(string $taskId,string $submissionId,string $decision,?string $notes): void {
  app(TenantPermissions::class)->authorize('inspections.verify');$notes=trim($notes??'');
  if(!in_array($decision,['approve','return'],true)||mb_strlen($notes)>2000||($decision==='return'&&$notes===''))$this->invalid('notes','Valid decision and return reason required.');
  DB::transaction(function()use($taskId,$submissionId,$decision,$notes){
   $task=InspectionTask::query()->lockForUpdate()->findOrFail($taskId);$e=InspectionExecution::query()->where('task_id',$taskId)->lockForUpdate()->firstOrFail();$data=$this->reviewData($taskId);abort_unless($data['submission']->id===$submissionId,409);
   DB::table('inspection_reviews')->insert(['id'=>(string)Str::ulid(),'tenant_id'=>$e->tenant_id,'submission_id'=>$submissionId,'reviewer_id'=>auth()->id(),'decision'=>$decision,'notes'=>$notes?:null,'reviewed_at'=>now('UTC')]);
   $this->transition($task,$e,'submitted',$decision==='approve'?'completed':'in_progress',$decision==='return'?['submitted_at'=>null]:[]);
   if($decision==='approve'){app(CorrectiveFindingFoundation::class)->synchronize($taskId);app(InspectionFollowUp::class)->afterApproval($taskId,$submissionId);}
  },3);
 }
}
