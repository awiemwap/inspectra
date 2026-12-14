<?php
namespace App\Services;
use App\Models\{InspectionTask,InspectionExecution};
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
final class InspectionEvidence {
 private function invalid(): never { throw ValidationException::withMessages(['evidence'=>'Invalid image or image exceeds permitted size.']); }
 public function encode(string $data,string $type): array {
  if(strlen($data)>7000000 || !preg_match('~^data:image/(png|jpeg|webp);base64,([A-Za-z0-9+/=]+)$~D',$data,$m)) $this->invalid();
  $raw=base64_decode($m[2],true); if($raw===false || strlen($raw)>5000000) $this->invalid();
  $info=@getimagesizefromstring($raw); if(!$info || !in_array($info[2],[IMAGETYPE_JPEG,IMAGETYPE_PNG,IMAGETYPE_WEBP],true) || $info[0]<1 || $info[1]<1 || $info[0]*$info[1]>12000000) $this->invalid();
  $im=@imagecreatefromstring($raw); if(!$im) $this->invalid();
  $scale=min(1,1280/max($info[0],$info[1])); $w=max(1,(int)round($info[0]*$scale));$h=max(1,(int)round($info[1]*$scale));
  $out=imagecreatetruecolor($w,$h); imagefill($out,0,0,imagecolorallocate($out,255,255,255)); imagecopyresampled($out,$im,0,0,0,0,$w,$h,$info[0],$info[1]);
  if($type==='signature'){ $ink=false; for($y=0;$y<$h&&!$ink;$y++) for($x=0;$x<$w;$x++) if((imagecolorat($out,$x,$y)&0xffffff)<0xdddddd){$ink=true;break;} if(!$ink)$this->invalid(); }
  ob_start(); imagejpeg($out,null,80); $bytes=ob_get_clean(); if(!$bytes || strlen($bytes)>1000000)$this->invalid();
  return ['kind'=>$type,'mime'=>'image/jpeg','data'=>base64_encode($bytes),'sha256'=>hash('sha256',$bytes),'bytes'=>strlen($bytes),'width'=>$w,'height'=>$h,'inspector_id'=>(int)auth()->id(),'received_at'=>now('UTC')->toIso8601String()];
 }
 public function store(string $id,string $qid,?string $data): void {
  DB::transaction(function()use($id,$qid,$data){
   $draft=app(InspectionDraft::class);$e=$draft->authorized($id);
   $quota=app(\App\Services\Saas\StorageQuota::class);if($quota::enabled())$quota->lock($e->tenant_id);
   InspectionTask::query()->whereKey($e->task_id)->lockForUpdate()->firstOrFail(); InspectionExecution::query()->whereKey($id)->lockForUpdate()->firstOrFail();$e=$draft->authorized($id);
   $q=array_column($e->template_snapshot['questions'],null,'id')[$qid]??null;
   abort_unless($q && in_array($q['type'],['photo','signature'],true),422);
   $mobilePhoto=$q['type']==='photo' && app(\App\Services\Api\ApiContext::class)->active();
   $value=$data===null?null:($mobilePhoto?app(\App\Services\Field\FieldPhoto::class)->encode($data):$this->encode($data,$q['type']));
   $key=['tenant_id'=>$e->tenant_id,'execution_id'=>$id,'question_id'=>$qid,'version_id'=>$e->version_id];$query=DB::table('inspection_answers')->where($key);$now=now('UTC');$fields=['value'=>$value===null?null:json_encode($value,JSON_THROW_ON_ERROR),'updated_at'=>$now];
   if($q['type']==='photo')$fields['mobile_photo_expires_at']=$mobilePhoto&&$value!==null
      ?now('UTC')->addDays(app(\App\Services\Field\FieldSettings::class)->read($e->tenant_id)['photo_days'])->format('Y-m-d H:i:s'):null;
   if($quota::enabled())$quota->check($e->tenant_id,$quota::imageBytes($query->lockForUpdate()->value('value')),$value['bytes']??0,'inspections.execute');
   if($query->exists())$query->update($fields);elseif($value!==null)DB::table('inspection_answers')->insert($key+$fields+['id'=>(string)Str::ulid(),'created_at'=>$now]);
  },3);
 }
}
