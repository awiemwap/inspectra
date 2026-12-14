<?php
namespace App\Services\Field;
use Illuminate\Support\Facades\DB;

/** Purge image payload only. Keep timestamp, original byte count/hash and immutable inspection record. */
final class PhotoRetention
{
    public function patrol(string $tenant,string $id): bool {
        return DB::transaction(function()use($tenant,$id){
            DB::table('tenants')->where('id',$tenant)->lockForUpdate()->first();
            $q=DB::table('safety_patrol_checks')->where('tenant_id',$tenant)->where('id',$id)
                ->whereNotNull('photo_data')->where('photo_expires_at','<=',now('UTC')->format('Y-m-d H:i:s'));
            if(!$q->lockForUpdate()->first())return false;
            return $q->update(['photo_data'=>null,'photo_bytes'=>0,'photo_deleted_at'=>now('UTC'),'photo_expires_at'=>null])===1;
        },3);
    }
    public function inspection(string $tenant,string $id): bool {
        return DB::transaction(function()use($tenant,$id){
            DB::table('tenants')->where('id',$tenant)->lockForUpdate()->first();
            $q=DB::table('inspection_answers')->where('tenant_id',$tenant)->where('id',$id)->where('mobile_photo_expires_at','<=',now('UTC')->format('Y-m-d H:i:s'));
            $a=$q->lockForUpdate()->first();
            if(!$a)return false;
            $e=DB::table('inspection_executions')->where('tenant_id',$tenant)->where('id',$a->execution_id)->where('status','completed')->first();
            if(!$e||!DB::table('inspection_tasks')->where('tenant_id',$tenant)->where('id',$e->task_id)->where('status','completed')->exists())return false;
            $s=DB::table('inspection_submissions')->where('tenant_id',$tenant)->where('execution_id',$e->id)->orderByDesc('revision')->first();
            if(!$s||!DB::table('inspection_reviews')->where('tenant_id',$tenant)->where('submission_id',$s->id)->where('decision','approve')->exists())return false;
            $v=json_decode($a->value??'null',true,32,JSON_THROW_ON_ERROR);$manifest=json_decode($s->answer_manifest,true,512,JSON_THROW_ON_ERROR);
            $hash=$manifest[$a->question_id]['sha256']??null;
            if(!is_array($v)||($v['kind']??null)!=='photo'||!is_string($hash)||!isset($v['data'],$v['sha256'])||!hash_equals($hash,$v['sha256']))return false;
            $raw=base64_decode($v['data'],true);
            if($raw===false||!hash_equals($hash,hash('sha256',$raw)))return false;
            unset($v['data']);$v['photo_deleted_at']=now('UTC')->toIso8601String();
            return $q->update(['value'=>json_encode($v,JSON_THROW_ON_ERROR),'mobile_photo_expires_at'=>null,'updated_at'=>now('UTC')])===1;
        },3);
    }
}
