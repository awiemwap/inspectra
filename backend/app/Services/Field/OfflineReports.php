<?php
namespace App\Services\Field;

use App\Models\{Asset,InspectionTask};
use App\Services\{AssetQrService,InspectionExecutionLifecycle,InspectionQuestionRules};
use App\Services\Api\{ApiContext,ApiFailure,ApiOperations,ApiTokens};
use App\Services\Saas\{StorageQuota,SubscriptionPolicy};
use App\Tenancy\{TenantContext,TenantPermissions};
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Offline evidence is deliberately not a verified execution or completed patrol. */
final class OfflineReports
{
    private function token(): object {return app(ApiContext::class)->token();}
    private function authorize(string $kind): void {
        $api=app(ApiContext::class);
        foreach(['api.external','assets.core','inspections.execute','inspections.qr'] as $feature)
            $api->authorize($feature,$feature==='assets.core'?'read':'write');
        app(TenantPermissions::class)->authorize('inspections.perform');
        if($this->token()->role!=='inspector')ApiFailure::fail(403,'inspector_required');
        if($kind==='patrol')app(SafetyPatrol::class)->authorize('write');
    }
    private function query() {
        $t=$this->token();
        return DB::table('offline_field_reports')->where('tenant_id',$t->tenant_id)->where('user_id',$t->user_id)
            ->where('membership_id',$t->membership_id)->where('membership_updated_at',$t->membership_updated_at);
    }
    private function task(string $id): InspectionTask {
        $task=InspectionTask::query()->where('assigned_user_id',auth()->id())->lockForUpdate()->findOrFail($id);
        if(!app(InspectionExecutionLifecycle::class)->canOpen($task)||!$task->asset?->is_active)ApiFailure::fail(409,'offline_task_changed');
        return $task;
    }
    private function snapshot(object $row): array {return json_decode($row->snapshot,true,64,JSON_THROW_ON_ERROR);}
    private function date(?string $date): ?string {return $date===null?null:str_replace(' ','T',$date).'Z';}
    private function project(object $r,bool $snapshot=false): array {
        $out=['id'=>$r->id,'kind'=>$r->kind,'task_id'=>$r->task_id,'status'=>$r->status,
            'issued_at'=>$this->date($r->issued_at),'expires_at'=>$this->date($r->expires_at),'sync_until'=>$this->date($r->sync_until),
            'received_at'=>$this->date($r->received_at),'reviewed_at'=>$this->date($r->reviewed_at),'review_note'=>$r->review_note];
        if($snapshot)$out['snapshot']=$this->snapshot($r);
        return $out;
    }
    private function point(Asset $a): array {
        $t=$this->token();
        if(!$a->is_active||!DB::table('asset_qr_identities')->where('tenant_id',$t->tenant_id)->where('asset_id',$a->id)->whereNull('revoked_at')->exists())
            ApiFailure::fail(409,'offline_qr_required');
        return ['id'=>$a->id,'code'=>$a->code,'name'=>$a->name];
    }
    public function prepare(array $d): array {
        $kind=$d['kind'];$d['request_id']=strtolower($d['request_id']);$this->authorize($kind);$t=$this->token();$now=now('UTC');
        $prior=$this->query()->where('request_id',$d['request_id'])->first();
        if($prior){
            if($prior->kind!==$kind||$prior->task_id!==($d['task_id']??null))ApiFailure::fail(409,'operation_conflict');
            return $this->project($prior,true);
        }
        if($this->query()->where('issued_at','>=',$now->copy()->subDay())->count()>=50)ApiFailure::fail(429,'rate_limited');
        if($this->query()->where('status','prepared')->where('sync_until','>=',ApiTokens::now())->count()>=12)ApiFailure::fail(409,'offline_limit');
        $s=app(FieldSettings::class)->read($t->tenant_id);$snapshot=['photo_days'=>$s['photo_days']];
        $taskId=null;
        if($kind==='inspection'){
            $task=$this->task($d['task_id']);$taskId=$task->id;
            if(DB::table('offline_field_reports')->where('tenant_id',$t->tenant_id)->where('task_id',$taskId)->whereIn('status',['pending_review','accepted'])->exists())ApiFailure::fail(409,'offline_task_changed');
            $v=$task->version()->firstOrFail();
            if(!in_array($v->status,['published','archived'],true)||!$v->published_at)ApiFailure::fail(409,'offline_task_changed');
            $questions=$v->questions()->get()->map(fn($q)=>$q->only(['id','key','label','type','position','is_required','config']))->values()->all();
            // Signatures require the standard online evidence path. Limit offline photo count and payload.
            if(!$questions||count($questions)>100||in_array('signature',array_column(array_filter($questions,fn($q)=>$q['is_required']),'type'),true)||count(array_filter($questions,fn($q)=>$q['type']==='photo'))>15)
                ApiFailure::fail(409,'offline_template_unsupported');
            $snapshot+=['title'=>$v->title,'version_id'=>$v->id,'checkpoints'=>[$this->point($task->asset)],'questions'=>$questions,
                'photo_required'=>false,'settings_revision'=>$s['revision']];
        }else{
            if(isset($d['task_id'])||!$s['checkpoints'])ApiFailure::fail(422,'offline_route_invalid');
            $points=[];foreach($s['checkpoints'] as $id)$points[]=$this->point(Asset::query()->findOrFail($id));
            $snapshot+=['title'=>__('offline.patrol'),'checkpoints'=>$points,'questions'=>[],'photo_required'=>$s['patrol_photo'],
                'min_minutes'=>$s['min_minutes'],'max_minutes'=>$s['max_minutes'],'min_gap_seconds'=>$s['min_gap_seconds'],'settings_revision'=>$s['revision']];
        }
        $snapshot['photo_available']=app(FieldSettings::class)->canPhoto($t->tenant_id,app(ApiContext::class)->policy());
        if(!$snapshot['photo_available']&&($snapshot['photo_required']||count(array_filter($snapshot['questions'],fn($q)=>$q['type']==='photo'&&$q['is_required']))))
            ApiFailure::fail(409,'quota_exceeded');
        $id=(string)Str::ulid();
        DB::table('offline_field_reports')->insert(['id'=>$id,'tenant_id'=>$t->tenant_id,'user_id'=>$t->user_id,
            'membership_id'=>$t->membership_id,'membership_updated_at'=>$t->membership_updated_at,'request_id'=>$d['request_id'],'kind'=>$kind,'task_id'=>$taskId,
            'snapshot'=>json_encode($snapshot,JSON_THROW_ON_ERROR),'issued_at'=>ApiTokens::now(),'expires_at'=>$now->copy()->addHours(48),
            'sync_until'=>$now->copy()->addDays(7),'status'=>'prepared']);
        return $this->project($this->query()->where('id',$id)->first(),true);
    }
    private function captured(mixed $value,object $r): int {
        if(!is_string($value)||!preg_match('/\A\d{4}-\d\d-\d\dT\d\d:\d\d:\d\d(?:\.\d{1,6})?Z\z/',$value))ApiFailure::fail(422,'offline_time_invalid');
        try{$dt=new \DateTimeImmutable($value);$time=$dt->getTimestamp();}catch(\Throwable){ApiFailure::fail(422,'offline_time_invalid');}
        if($dt->format('Y-m-d\TH:i:s')!==substr($value,0,19)||$time<strtotime($r->issued_at.' UTC')-120||$time>strtotime($r->expires_at.' UTC')||$time>now('UTC')->timestamp+120)
            ApiFailure::fail(422,'offline_time_invalid');
        return $time;
    }
    private function photo(string $data,object $r,array &$hashes,int &$bytes): array {
        $photo=app(FieldPhoto::class)->encode($data);
        $hash=$photo['source_hash'];$tenant=$r->tenant_id;
        if(isset($hashes[$hash])||DB::table('offline_field_photo_hashes')->where('tenant_id',$tenant)->where('source_hash',$hash)->exists()
            ||DB::table('safety_patrol_checks')->where('tenant_id',$tenant)->where('source_hash',$hash)->exists())
            ApiFailure::fail(422,'patrol_photo_reused');
        $hashes[$hash]=true;$bytes+=$photo['bytes'];
        return $photo;
    }
    public function sync(string $id,array $d): array {
        $r=$this->query()->where('id',$id)->lockForUpdate()->first();
        if(!$r)ApiFailure::fail(404,'not_found');
        $this->authorize($r->kind);
        $hash=ApiOperations::fingerprint($d);
        if($r->status!=='prepared'){
            if($r->payload_hash&&hash_equals($r->payload_hash,$hash))return $this->project($r);
            ApiFailure::fail(409,'operation_conflict');
        }
        if($r->sync_until<ApiTokens::now())ApiFailure::fail(409,'offline_expired');
        $s=$this->snapshot($r);$t=$this->token();
        $settings=app(FieldSettings::class)->read($t->tenant_id);
        if($r->kind==='inspection'){
            $task=$this->task($r->task_id);
            if(DB::table('offline_field_reports')->where('tenant_id',$t->tenant_id)->where('task_id',$r->task_id)->where('id','<>',$id)->whereIn('status',['pending_review','accepted'])->exists())ApiFailure::fail(409,'offline_task_changed');
            if($task->version_id!==$s['version_id']||$task->asset_id!==$s['checkpoints'][0]['id'])ApiFailure::fail(409,'offline_task_changed');
        }elseif(array_column($s['checkpoints'],'id')!==$settings['checkpoints']||
            $settings['min_minutes']!==$s['min_minutes']||$settings['max_minutes']!==$s['max_minutes']||
            $settings['min_gap_seconds']!==$s['min_gap_seconds']||$settings['patrol_photo']!==$s['photo_required'])
            ApiFailure::fail(409,'offline_route_changed');
        if(count($d['checks'])!==count($s['checkpoints'])||!array_is_list($d['checks']))ApiFailure::fail(422,'patrol_incomplete');
        $started=$this->captured($d['started_at'],$r);$finished=$this->captured($d['finished_at'],$r);
        if($finished<$started)ApiFailure::fail(422,'offline_time_invalid');
        $checks=[];$hashes=[];$bytes=0;$previous=null;
        foreach($d['checks'] as $i=>$check){
            $point=$s['checkpoints'][$i];$time=$this->captured($check['captured_at'],$r);
            if($time<$started||$time>$finished||($previous!==null&&$time-$previous<($s['min_gap_seconds']??0)))ApiFailure::fail(422,'offline_time_invalid');
            $previous=$time;
            $a=app(AssetQrService::class)->resolve($check['qr']);
            if($a->id!==$point['id'])ApiFailure::fail(422,'patrol_wrong_checkpoint');
            $gps=$check['sample']??null;
            if($gps!==null){
                $gps=validator($gps,['latitude'=>'required|numeric|between:-90,90','longitude'=>'required|numeric|between:-180,180',
                    'accuracy_meters'=>'required|numeric|min:0|max:100000','captured_at'=>'required|string|max:32','is_mock_location'=>'required|boolean'])->validate();
                $this->captured($gps['captured_at'],$r);
            }
            $photo=null;
            if(isset($check['image'])){
                if(!$s['photo_available']||($r->kind==='patrol'&&!$s['photo_required']))ApiFailure::fail(403,'feature_or_lifecycle_denied');
                $photo=$this->photo($check['image'],$r,$hashes,$bytes);
            }elseif($s['photo_required'])ApiFailure::fail(422,'patrol_photo_required');
            $checks[]=['asset'=>$point,'captured_at'=>$check['captured_at'],'gps'=>$gps,'gps_status'=>$gps===null?'unavailable':($gps['is_mock_location']?'mock_reported':'unverified'),'photo'=>$photo];
        }
        if($r->kind==='patrol'&&($finished-$started<$s['min_minutes']*60||$finished-$started>$s['max_minutes']*60))ApiFailure::fail(422,'offline_time_invalid');
        $answers=[];$expected=array_column($s['questions'],null,'id');
        if(array_diff(array_keys($d['answers']),array_keys($expected)))ApiFailure::fail(422,'validation_failed');
        foreach($expected as $qid=>$q){
            $v=$d['answers'][$qid]??null;
            if($q['type']==='photo'){
                if($v===null||$v===''){if($q['is_required'])ApiFailure::fail(422,'patrol_photo_required');continue;}
                if(!$s['photo_available']||!is_string($v))ApiFailure::fail(422,'validation_failed');
                $answers[$qid]=['label'=>$q['label'],'photo'=>$this->photo($v,$r,$hashes,$bytes)];
            }else{
                $v=InspectionQuestionRules::answer($q['type'],$q['config']??[],$v,(bool)$q['is_required']);
                $answers[$qid]=['label'=>$q['label']]+$v;
            }
        }
        if($bytes>0)app(StorageQuota::class)->check($r->tenant_id,0,$bytes,'inspections.execute');
        foreach(array_keys($hashes) as $source)DB::table('offline_field_photo_hashes')->insert(['tenant_id'=>$r->tenant_id,'report_id'=>$id,'source_hash'=>$source]);
        $content=['capture_mode'=>'offline','started_at'=>$d['started_at'],'finished_at'=>$d['finished_at'],'checks'=>$checks,'answers'=>$answers];
        $this->query()->where('id',$id)->update(['status'=>'pending_review','payload_hash'=>$hash,'report'=>json_encode($content,JSON_THROW_ON_ERROR),
            'received_at'=>ApiTokens::now(),'photo_bytes'=>$bytes,'photo_expires_at'=>$bytes?now('UTC')->addDays(min($settings['photo_days'],$s['photo_days'])):null]);
        return $this->project($this->query()->where('id',$id)->first());
    }
    public function status(string $id): array {
        $r=$this->query()->where('id',$id)->first();if(!$r)ApiFailure::fail(404,'not_found');
        $this->authorize($r->kind);return $this->project($r);
    }
    public function cancel(string $id): array {
        $r=$this->query()->where('id',$id)->lockForUpdate()->first();if(!$r)ApiFailure::fail(404,'not_found');
        app(ApiContext::class)->authorize('api.external','write');
        if($r->status==='prepared')$this->query()->where('id',$id)->update(['status'=>'cancelled']);
        return $this->project($this->query()->where('id',$id)->first());
    }
    public function canReview(string $operation='read'): bool {
        $p=app(SubscriptionPolicy::class);
        return app(TenantPermissions::class)->roleAllows('inspections.verify')
            && DB::table('tenant_memberships')->where('tenant_id',app(TenantContext::class)->id())->where('user_id',auth()->id())->where('status','active')->whereIn('role',['owner','supervisor'])->exists()
            &&$p->allows($p->forCurrentTenant(),'inspections.execute',$operation);
    }
    public function review(string $id,string $decision,string $note): void {
        abort_unless(in_array($decision,['accepted','rejected'],true)&&mb_strlen(trim($note))>=3&&mb_strlen($note)<=1000,422);
        $tenant=app(TenantContext::class)->id();
        DB::transaction(function()use($tenant,$id,$decision,$note){
            DB::table('tenants')->where('id',$tenant)->lockForUpdate()->first();
            abort_unless($this->canReview('write'),403);
            $q=DB::table('offline_field_reports')->where('tenant_id',$tenant)->where('id',$id);
            $r=$q->lockForUpdate()->first();abort_unless($r,404);abort_unless($r->status==='pending_review'&&(int)$r->user_id!==(int)auth()->id(),409);
            $q->update(['status'=>$decision,'review_note'=>trim($note),'reviewed_at'=>now('UTC'),'reviewed_by'=>auth()->id()]);
        },3);
    }
    public function purge(string $tenant,string $id): bool {
        return DB::transaction(function()use($tenant,$id){
            DB::table('tenants')->where('id',$tenant)->lockForUpdate()->first();
            $q=DB::table('offline_field_reports')->where('tenant_id',$tenant)->where('id',$id)->where('photo_expires_at','<=',now('UTC'))->where('photo_bytes','>',0);
            $r=$q->lockForUpdate()->first();if(!$r)return false;
            $data=json_decode($r->report,true,64,JSON_THROW_ON_ERROR);
            foreach(['checks','answers'] as $key)foreach($data[$key] as &$entry)if(isset($entry['photo']['data']))unset($entry['photo']['data']);
            unset($entry);
            return $q->update(['report'=>json_encode($data,JSON_THROW_ON_ERROR),'photo_bytes'=>0,'photo_expires_at'=>null,'photo_deleted_at'=>now('UTC')])===1;
        },3);
    }
}
