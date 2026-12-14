<?php
namespace App\Http\Controllers\Api;
use App\Services\Api\{ApiContext,ApiFailure,ApiOperations};
use App\Services\Field\{FieldSettings,SafetyPatrol,PushDelivery};
use App\Services\Notifications\ReminderInbox;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
final class FieldController
{
    private function context(): ApiContext{return app(ApiContext::class);}
    private function input(Request $r,array $rules): array {
        if(!$r->isJson())ApiFailure::fail(415,'json_required');
        return validator($r->json()->all(),$rules)->validate();
    }
    public function settings(): array {
        $t=$this->context()->token();$svc=app(FieldSettings::class);$s=$svc->read($t->tenant_id);$p=$this->context()->policy();
        return ['data'=>['patrol_enabled'=>$t->role==='inspector'&&$s['patrol_enabled']&&$svc->patrolAccess($p,'write'),
            'photo_available'=>($p['can_write']??false)&&($p['features']['inspections.execute']??false)&&($p['quotas']['storage.bytes']['mode']==='unlimited'||(int)$p['quotas']['storage.bytes']['limit']>0),'photo_days'=>$s['photo_days'],'photo_max_bytes'=>100000,
            'announcement'=>$s['announcement_enabled']?$s['announcement']:'',
            'announcement_enabled'=>(bool)$s['announcement_enabled'], 'announcement_revision'=>$s['revision'],
            'push_enabled'=>config('inspectra-field.push_enabled')===true,
            'push_configured'=>app(PushDelivery::class)->diagnosis()==='configured',
            'firebase_project'=>config('inspectra-field.push_enabled')===true?config('inspectra-field.firebase_project'):null]];
    }
    public function patrols(): array {return ['data'=>['patrols'=>app(SafetyPatrol::class)->listing()]];}
    public function start(Request $r): array {
        $d=$this->input($r,['operation_id'=>'required|uuid']);$svc=app(SafetyPatrol::class);$svc->authorize('write');
        return app(ApiOperations::class)->perform($d['operation_id'],'patrol_start',$this->context()->token()->tenant_id,[],fn()=>$svc->start());
    }
    public function challenge(string $tenant,string $patrol): array {return ['data'=>app(SafetyPatrol::class)->challenge($patrol)];}
    public function check(Request $r,string $tenant,string $patrol): array {
        $d=$this->input($r,['operation_id'=>'required|uuid','position'=>'required|integer|min:0|max:29',
            'challenge'=>'required|string|regex:/\A[a-f0-9]{64}\z/','qr'=>'required|string|max:512',
            'sample'=>'required|array:latitude,longitude,accuracy_meters,captured_at,is_mock_location','image'=>'nullable|string|max:133400']);
        $svc=app(SafetyPatrol::class);$svc->authorize('write');
        // Existing operation ledger never stores raw photo, GPS or challenge; only payload fingerprint and safe response.
        return app(ApiOperations::class)->perform($d['operation_id'],'patrol_check',$patrol,$d,fn()=>$svc->check($patrol,$d));
    }
    public function finish(Request $r,string $tenant,string $patrol): array {
        $d=$this->input($r,['operation_id'=>'required|uuid']);$svc=app(SafetyPatrol::class);$svc->authorize('write');
        return app(ApiOperations::class)->perform($d['operation_id'],'patrol_finish',$patrol,[],fn()=>$svc->finish($patrol));
    }
    public function cancel(string $tenant,string $patrol): array {return ['data'=>app(SafetyPatrol::class)->cancel($patrol)];}
    public function registerPush(Request $r): array {
        $d=$this->input($r,['registration'=>'required|string|min:20|max:2048|regex:/\A[A-Za-z0-9_:.-]+\z/']);
        app(PushDelivery::class)->register($this->context()->token(),$d['registration']);return ['data'=>['registered'=>true]];
    }
    public function testPush(): array {
        app(PushDelivery::class)->testDevice($this->context()->token());
        return ['data'=>['accepted_by_fcm'=>true]];
    }
    public function unregisterPush(): array {
        $t=$this->context()->token();DB::table('mobile_push_devices')->where('tenant_id',$t->tenant_id)->where('token_id',$t->id)->delete();
        return ['data'=>['registered'=>false]];
    }
    public function inbox(): array {
        // Do not include internal subject ids, email, notes or GPS.
        $rows=app(ReminderInbox::class)->page(null,25)['items'];
        return ['data'=>['items'=>array_map(fn($r)=>['kind'=>$r->kind,'created_at'=>$r->created_at.'Z',
            'due_at'=>$r->due_at.'Z','label'=>ReminderInbox::label($r->kind),'reference'=>$r->reference??null],$rows)]];
    }
}
