<?php
namespace App\Services;
use App\Models\{InspectionExecution,InspectionTask,InspectionAnswer};
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
final class InspectionDraft {
 public function authorized(string $id): InspectionExecution {
  $e=InspectionExecution::query()->findOrFail($id);
  app(InspectionChecklist::class)->snapshot($e);
  $api=app(\App\Services\Api\ApiContext::class);
  if($api->active()){ $api->authorize('inspections.execute','write'); abort_unless($api->hasGrant($id),403); return $e; }
  $g=session()->get('inspectra.checklist.'.$id);
  abort_unless(is_array($g)&&($g['tenant']??null)===$e->tenant_id&&($g['user']??null)===(int)auth()->id()&&($g['expires']??0)>=time(),403);
  return $e;
 }
 public function load(string $id): array {
  $e=$this->authorized($id);
  return InspectionAnswer::query()->where('execution_id',$e->id)->get()->mapWithKeys(fn($a)=>[$a->question_id=>$a->value])->all();
 }
 public function evaluate(array $snapshot,array $answers): array {
  $values=[];$pass=0;$fail=0;$na=0;$missing=0;$answered=0;
  $questions=array_column($snapshot['questions'],null,'id');
  if(array_diff_key($answers,$questions)) throw ValidationException::withMessages(['answers'=>'Unknown question.']);
  foreach($questions as $id=>$q){
   $c=$q['config']??[];$type=$q['type'];$v=$answers[$id]??null;
   if(in_array($type,['photo','signature'],true)){ $values[$id]=$v; if(is_array($v)&&isset($v['sha256'], $v['data']))$answered++;elseif($q['is_required'])$missing++;continue; }
   try{$r=InspectionQuestionRules::answer($type,$c,$v,false);}catch(ValidationException $ex){throw ValidationException::withMessages(['answers.'.$id=>$ex->getMessage()]);}
   $values[$id]=$r['value'];
   if($r['value']===null){if($q['is_required'])$missing++;continue;}
   $answered++;
   if($type==='pass_fail_na'&&$v==='na'){$na++;continue;}
   $scorable=$type==='pass_fail_na'||($type==='boolean'&&isset($c['expected']))||($type==='number'&&(isset($c['min'])||isset($c['max'])))||($type==='date'&&(isset($c['min_date'])||isset($c['max_date'])));
   if($scorable){if($r['finding'])$fail++;else $pass++;}
  }
  return ['findings'=>app(InspectionFindingDetection::class)->detect($snapshot,$values),'values'=>$values,'pass'=>$pass,'fail'=>$fail,'na'=>$na,'missing'=>$missing,'answered'=>$answered,'total'=>count($questions),'score'=>$pass+$fail?round(100*$pass/($pass+$fail),2):null];
 }
 public function save(string $id,array $answers): array {
  return DB::transaction(function()use($id,$answers){
   $e=$this->authorized($id);
   InspectionTask::query()->whereKey($e->task_id)->lockForUpdate()->firstOrFail();
   $e=InspectionExecution::query()->whereKey($id)->lockForUpdate()->firstOrFail();
   $e=$this->authorized($id);
   $saved=$this->load($id);
   foreach($e->template_snapshot['questions'] as $q) if(in_array($q['type'],['photo','signature'],true)) $answers[$q['id']]=$saved[$q['id']]??null;
   $result=$this->evaluate($e->template_snapshot,$answers);
   $now=now('UTC');
   foreach($result['values'] as $qid=>$value){
    if(in_array(array_column($e->template_snapshot['questions'],null,'id')[$qid]['type'],['photo','signature'],true))continue;
    $key=['tenant_id'=>$e->tenant_id,'execution_id'=>$e->id,'question_id'=>$qid,'version_id'=>$e->version_id];
    $query=DB::table('inspection_answers')->where($key);
    $data=['value'=>$value===null?null:json_encode($value,JSON_THROW_ON_ERROR),'updated_at'=>$now];
    if($query->exists())$query->update($data);
    elseif($value!==null)DB::table('inspection_answers')->insert($key+$data+['id'=>(string)Str::ulid(),'created_at'=>$now]);
   }
   return $result;
  },3);
 }
}
