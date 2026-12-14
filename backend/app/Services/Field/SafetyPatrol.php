<?php
namespace App\Services\Field;
use App\Models\Asset;
use App\Services\{AssetQrService,GeofenceResolver,GeofenceDistance};
use App\Services\Api\{ApiContext,ApiFailure,ApiTokens};
use App\Services\Saas\StorageQuota;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Online, tenant/user-bound workflow. MobileBearer serializes user and tenant writes. */
final class SafetyPatrol
{
    private function token(): object {return app(ApiContext::class)->token();}
    private function rows() { $t=$this->token();return DB::table('safety_patrols')->where('tenant_id',$t->tenant_id)->where('user_id',$t->user_id); }
    private function settings(): array {return app(FieldSettings::class)->read($this->token()->tenant_id);}
    public function authorize(string $op='read'): array {
        $t=$this->token();$s=$this->settings();
        if($t->role!=='inspector'||!$s['patrol_enabled']||!app(FieldSettings::class)->patrolAccess(app(ApiContext::class)->policy(),$op))
            ApiFailure::fail(403,'patrol_denied');
        return $s;
    }
    private function snapshot(object $r): array {return json_decode($r->snapshot,true,32,JSON_THROW_ON_ERROR);}
    private function row(string $id): object {
        $r=$this->rows()->where('id',$id)->lockForUpdate()->first();
        if(!$r)ApiFailure::fail(404,'not_found');
        return $r;
    }
    public function project(object $r): array {
        $s=$this->snapshot($r);
        $status=$r->status==='active'&&$r->deadline_at<ApiTokens::now()?'expired':$r->status;
        return ['id'=>$r->id,'status'=>$status,'started_at'=>str_replace(' ','T',$r->started_at).'Z','deadline_at'=>str_replace(' ','T',$r->deadline_at).'Z',
            'earliest_finish_at'=>str_replace(' ','T',$r->earliest_finish_at).'Z','finished_at'=>$r->finished_at===null?null:str_replace(' ','T',$r->finished_at).'Z',
            'server_at'=>str_replace(' ','T',ApiTokens::now()).'Z','position'=>(int)$r->position,'checkpoints'=>$s['checkpoints'],
            'photo_required'=>$s['photo_required'],'min_gap_seconds'=>$s['min_gap_seconds']];
    }
    private function active(string $id): object {
        $this->authorize('write');$r=$this->row($id);
        if($r->status!=='active'||$r->deadline_at<ApiTokens::now())ApiFailure::fail(409,'patrol_not_active');
        return $r;
    }
    public function listing(): array {
        $this->authorize();return $this->rows()->orderByDesc('id')->limit(30)->get()->map(fn($r)=>$this->project($r))->all();
    }
    public function start(): array {
        $s=$this->authorize('write');$t=$this->token();$now=now('UTC');
        $this->rows()->where('status','active')->where('deadline_at','<',$now->format('Y-m-d H:i:s'))->update(['status'=>'expired','challenge_hash'=>null,'challenge_token_id'=>null,'challenge_expires_at'=>null,'challenge_issued_at'=>null]);
        $r=$this->rows()->where('status','active')->lockForUpdate()->first();
        if($r)return $this->project($r);
        if(!$s['checkpoints']||($s['patrol_photo']&&!app(FieldSettings::class)->canPhoto($t->tenant_id,app(ApiContext::class)->policy())))
            ApiFailure::fail(409,'patrol_unavailable');
        $checkpoints=[];
        foreach($s['checkpoints'] as $id){
            $a=Asset::query()->where('is_active',true)->findOrFail($id);
            $g=app(GeofenceResolver::class)->resolve($id);
            $q=DB::table('asset_qr_identities')->where('tenant_id',$t->tenant_id)->where('asset_id',$id)->whereNull('revoked_at')->first();
            if(!$g||!$q)ApiFailure::fail(409,'patrol_unavailable');
            $checkpoints[]=['id'=>$id,'code'=>$a->code,'name'=>$a->name];
        }
        $id=(string)Str::ulid();
        DB::table('safety_patrols')->insert(['id'=>$id,'tenant_id'=>$t->tenant_id,'user_id'=>$t->user_id,'status'=>'active',
            'snapshot'=>json_encode(['checkpoints'=>$checkpoints,'min_gap_seconds'=>$s['min_gap_seconds'],'photo_required'=>$s['patrol_photo'],'photo_days'=>$s['photo_days']],JSON_THROW_ON_ERROR),
            'started_at'=>$now->format('Y-m-d H:i:s'),'earliest_finish_at'=>$now->copy()->addMinutes($s['min_minutes'])->format('Y-m-d H:i:s'),
            'deadline_at'=>$now->copy()->addMinutes($s['max_minutes'])->format('Y-m-d H:i:s')]);
        return $this->project($this->row($id));
    }
    public function challenge(string $id): array {
        $r=$this->active($id);$s=$this->snapshot($r);
        if($r->position>=count($s['checkpoints']))ApiFailure::fail(409,'patrol_all_checked');
        if($r->last_check_at && strtotime($r->last_check_at.' UTC')+$s['min_gap_seconds']>now('UTC')->timestamp)
            ApiFailure::fail(409,'patrol_too_fast');
        $challenge=bin2hex(random_bytes(32));$expires=min($r->deadline_at,now('UTC')->addMinutes(3)->format('Y-m-d H:i:s'));
        $this->rows()->where('id',$id)->update(['challenge_hash'=>hash('sha256',$challenge),'challenge_token_id'=>$this->token()->id,'challenge_expires_at'=>$expires,'challenge_issued_at'=>ApiTokens::now()]);
        return ['challenge'=>$challenge,'expires_at'=>str_replace(' ','T',$expires).'Z','position'=>(int)$r->position];
    }
    public function validateSample(array $sample,object $g): array {
        $number=static fn($v,$min,$max)=>(is_int($v)||is_float($v))&&is_finite((float)$v)&&$v>=$min&&$v<=$max?(float)$v:null;
        $lat=$number($sample['latitude']??null,-90,90);$lon=$number($sample['longitude']??null,-180,180);
        $acc=$number($sample['accuracy_meters']??null,0.01,100000);
        $raw=$sample['captured_at']??null;$parsed=null;
        if(is_string($raw)&&preg_match('/\A\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:\.\d{1,6})?(?:Z|[+-]\d{2}:\d{2})\z/',$raw)){
            try{$parsed=new \DateTimeImmutable($raw);$errors=\DateTimeImmutable::getLastErrors();if($errors&&($errors['warning_count']||$errors['error_count']))$parsed=null;}catch(\Exception){}
        }
        $now=now('UTC')->timestamp;
        if($lat===null||$lon===null||$acc===null||!$parsed||$parsed->getTimestamp()<$now-60||$parsed->getTimestamp()>$now+10||($sample['is_mock_location']??null)!==false)
            ApiFailure::fail(422,'patrol_location_invalid');
        $distance=app(GeofenceDistance::class)->meters((float)$g->latitude,(float)$g->longitude,$lat,$lon);
        if($acc>(float)$g->max_accuracy_meters||$distance+$acc>(float)$g->radius_meters)ApiFailure::fail(422,'patrol_outside_geofence');
        return ['latitude'=>$lat,'longitude'=>$lon,'accuracy_meters'=>$acc,'distance_meters'=>$distance,'captured_at'=>$parsed->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d H:i:s')];
    }
    public function check(string $id,array $d): array {
        $r=$this->active($id);$s=$this->snapshot($r);$t=$this->token();$now=ApiTokens::now();
        if(!$r->challenge_hash||$r->challenge_token_id!==$t->id||$r->challenge_expires_at<$now||!hash_equals($r->challenge_hash,hash('sha256',$d['challenge'])))
            ApiFailure::fail(409,'patrol_challenge_expired');
        if((int)$r->position!==(int)$d['position'] || !isset($s['checkpoints'][$r->position]))ApiFailure::fail(409,'patrol_wrong_checkpoint');
        if($r->last_check_at && strtotime($r->last_check_at.' UTC')+$s['min_gap_seconds']>now('UTC')->timestamp)ApiFailure::fail(409,'patrol_too_fast');
        $expected=$s['checkpoints'][$r->position]['id'];
        $asset=app(AssetQrService::class)->resolve($d['qr']);
        if($asset->id!==$expected)ApiFailure::fail(422,'patrol_wrong_checkpoint');
        $g=app(GeofenceResolver::class)->resolve($expected);
        if(!$g)ApiFailure::fail(422,'patrol_location_invalid');
        $sample=$this->validateSample($d['sample'],$g);
        if(!$r->challenge_issued_at || strtotime($sample['captured_at'].' UTC')<strtotime($r->challenge_issued_at.' UTC')-10)ApiFailure::fail(422,'patrol_location_invalid');
        $photo=null;
        if($s['photo_required']){
            if(!is_string($d['image']??null))ApiFailure::fail(422,'patrol_photo_required');
            $photo=app(FieldPhoto::class)->encode($d['image']);
            if(DB::table('safety_patrol_checks')->where('tenant_id',$t->tenant_id)->where('source_hash',$photo['source_hash'])->exists()||DB::table('offline_field_photo_hashes')->where('tenant_id',$t->tenant_id)->where('source_hash',$photo['source_hash'])->exists())ApiFailure::fail(422,'patrol_photo_reused');
            app(StorageQuota::class)->check($t->tenant_id,0,$photo['bytes'],'inspections.execute');
        }elseif(isset($d['image']))ApiFailure::fail(422,'patrol_photo_not_enabled');
        DB::table('safety_patrol_checks')->insert(['id'=>(string)Str::ulid(),'tenant_id'=>$t->tenant_id,'patrol_id'=>$id,'asset_id'=>$expected,
            'position'=>$r->position,'received_at'=>$now,'source_hash'=>$photo['source_hash']??null,'photo_hash'=>$photo['sha256']??null,
            'photo_bytes'=>$photo['bytes']??0,'photo_original_bytes'=>$photo['bytes']??0,'photo_data'=>$photo['data']??null,'photo_expires_at'=>$photo?now('UTC')->addDays($s['photo_days'])->format('Y-m-d H:i:s'):null]+$sample);
        $this->rows()->where('id',$id)->update(['position'=>$r->position+1,'last_check_at'=>$now,'challenge_hash'=>null,'challenge_token_id'=>null,'challenge_expires_at'=>null,'challenge_issued_at'=>null]);
        return $this->project($this->row($id));
    }
    public function finish(string $id): array {
        $r=$this->active($id);$s=$this->snapshot($r);$now=ApiTokens::now();
        if((int)$r->position!==count($s['checkpoints']))ApiFailure::fail(409,'patrol_incomplete');
        if($r->earliest_finish_at>$now)ApiFailure::fail(409,'patrol_too_fast');
        $this->rows()->where('id',$id)->update(['status'=>'completed','finished_at'=>$now,'challenge_hash'=>null,'challenge_token_id'=>null,'challenge_expires_at'=>null,'challenge_issued_at'=>null]);
        return $this->project($this->row($id));
    }
    public function cancel(string $id): array {
        // Allow abandoning a previously started run, not changing any completed record.
        if($this->token()->role!=='inspector')ApiFailure::fail(403,'patrol_denied');
        app(ApiContext::class)->authorize('api.external','write');
        $r=$this->row($id);
        if($r->status==='active')$this->rows()->where('id',$id)->update(['status'=>$r->deadline_at<ApiTokens::now()?'expired':'cancelled','finished_at'=>ApiTokens::now(),'challenge_hash'=>null,'challenge_token_id'=>null,'challenge_expires_at'=>null,'challenge_issued_at'=>null]);
        return $this->project($this->row($id));
    }
}
