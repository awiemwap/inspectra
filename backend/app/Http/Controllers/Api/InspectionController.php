<?php
namespace App\Http\Controllers\Api;

use App\Models\{Asset,AssetType,InspectionExecution,InspectionTask};
use App\Services\{AssetQrService,InspectionDraft,InspectionEvidence,InspectionExecutionLifecycle,InspectionSubmission};
use App\Services\Api\{ApiContext,ApiFailure,ApiOperations};
use App\Tenancy\TenantPermissions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class InspectionController
{
    private function api(): ApiContext {return app(ApiContext::class);}
    private function operations(): ApiOperations {return app(ApiOperations::class);}
    private function inspector(string $operation='read'): void
    {
        $this->api()->authorize('inspections.execute',$operation);
        app(TenantPermissions::class)->authorize('inspections.perform',$operation);
        if($this->api()->token()->role!=='inspector') ApiFailure::fail(403,'inspector_required');
    }
    private function page(Request $r,mixed $q,callable $map): array
    {
        $d=$r->validate(['page'=>'sometimes|integer|min:1|max:10000','per_page'=>'sometimes|integer|min:1|max:100']);
        $page=(int)($d['page']??1);$size=(int)($d['per_page']??25);
        $rows=$q->offset(($page-1)*$size)->limit($size+1)->get();
        return ['data'=>$rows->take($size)->map($map)->values()->all(),'meta'=>['page'=>$page,'per_page'=>$size,'has_more'=>$rows->count()>$size]];
    }
    private function assetData(Asset $a): array
    {
        return ['id'=>$a->id,'code'=>$a->code,'name'=>$a->name,'active'=>$a->is_active,'asset_type_id'=>$a->asset_type_id,'area_id'=>$a->area_id];
    }
    public function assets(Request $r): array
    {
        $this->api()->authorize('assets.core');app(TenantPermissions::class)->authorize('assets.view');
        return $this->page($r,Asset::query()->where('is_active',true)->orderBy('id'),fn($a)=>$this->assetData($a));
    }
    /** Tenant-defined types; APAR classification is selected explicitly, never inferred from names. */
    public function assetTypes(Request $r): array
    {
        $this->api()->authorize('assets.core');app(TenantPermissions::class)->authorize('assets.view');
        return $this->page($r,AssetType::query()->where('is_active',true)->with('category')->orderBy('name')->orderBy('id'),
            fn($type)=>['id'=>$type->id,'code'=>$type->code,'name'=>$type->name,'category'=>$type->category?->name]);
    }
    public function asset(string $tenant,string $asset): array
    {
        $this->api()->authorize('assets.core');app(TenantPermissions::class)->authorize('assets.view');
        return ['data'=>$this->assetData(Asset::query()->where('is_active',true)->findOrFail($asset))];
    }
    public function assetProfile(Request $r,string $tenant,string $asset): array
    {
        $this->api()->authorize('assets.core');app(TenantPermissions::class)->authorize('assets.view');
        $d=$r->validate(['page'=>'sometimes|integer|min:1|max:'.\App\Services\PublicAssetQr::MAX_PAGE]);
        $record=Asset::query()->where('is_active',true)->findOrFail($asset);
        return ['data'=>app(\App\Services\MobileAssetProfile::class)->get($record,(int)($d['page']??1))];
    }
    public function resolveQr(Request $r): array
    {
        $this->api()->authorize('assets.core');$this->api()->authorize('inspections.qr');
        if(!$r->isJson()) ApiFailure::fail(415,'json_required');
        $d=validator($r->json()->all(),['qr'=>'required|string|max:'.\App\Services\AssetQrPayload::MAX_LENGTH])->validate();
        return ['data'=>$this->assetData(app(AssetQrService::class)->resolve($d['qr']))];
    }
    private function task(string $id,bool $lock=false): InspectionTask
    {
        $q=InspectionTask::query()->where('assigned_user_id',auth()->id());
        if($lock)$q->lockForUpdate();
        return $q->findOrFail($id);
    }
    private function taskData(InspectionTask $t): array
    {
        $a=$t->asset;$e=InspectionExecution::query()->where('task_id',$t->id)->where('inspector_id',auth()->id())->first();
        return ['id'=>$t->id,'status'=>$t->status,'priority'=>$t->priority,'due_at'=>$t->due_at?->utc()->toIso8601String(),'instructions'=>$t->instructions,'asset'=>$a?$this->assetData($a):null,
            'version_id'=>$t->version_id,'execution_id'=>$e?->id,'qr_policy'=>DB::table('tenants')->where('id',$t->tenant_id)->value('inspection_qr_policy')];
    }
    public function tasks(Request $r): array
    {
        $this->inspector();
        $ulid='[0-7][0-9A-HJKMNP-TV-Za-hjkmnp-tv-z]{25}';
        $d=$r->validate(['status'=>'sometimes|in:pending,in_progress,submitted,completed,cancelled',
            'asset_type_ids'=>['sometimes','string','max:674','regex:/\A'.$ulid.'(?:,'.$ulid.'){0,24}\z/'],
            'asset_id'=>['sometimes','string','regex:/\A'.$ulid.'\z/']]);
        $query=InspectionTask::query()->where('assigned_user_id',auth()->id())->when(isset($d['status']),fn($q)=>$q->where('status',$d['status']));
        if(isset($d['asset_type_ids'])) {
            $types=explode(',',$d['asset_type_ids']);
            $query->whereHas('asset',fn($q)=>$q->where('is_active',true)->whereIn('asset_type_id',$types));
        }
        if(isset($d['asset_id'])) $query->where('asset_id',$d['asset_id']);
        return $this->page($r,$query->orderBy('due_at')->orderBy('id'),fn($t)=>$this->taskData($t));
    }
    public function showTask(string $tenant,string $task): array
    {
        $this->inspector();return ['data'=>$this->taskData($this->task($task))];
    }
    private function locationInput(Request $r,bool $revision=false): array
    {
        if(!$r->isJson()) ApiFailure::fail(415,'json_required');
        $rules=['operation_id'=>'required|uuid','sample'=>'required|array:latitude,longitude,accuracy_meters,captured_at,is_mock_location','qr'=>'nullable|string|max:'.\App\Services\AssetQrPayload::MAX_LENGTH];
        if($revision)$rules['revision']='required|string|regex:/\A[a-f0-9]{64}\z/';
        return validator($r->json()->all(),$rules)->validate();
    }
    public function start(Request $r,string $tenant,string $task): mixed
    {
        $this->inspector('write');$d=$this->locationInput($r);
        $record=$this->task($task,true);
        try {
            return $this->operations()->perform($d['operation_id'],'start',$record->id,['sample'=>$d['sample'],'qr'=>$d['qr']??''],function()use($record,$d){
                $e=app(InspectionExecutionLifecycle::class)->start($record->id,$d['sample'],$d['qr']??'');
                $this->api()->grant($e->id);
                return ['execution_id'=>$e->id,'task_id'=>$record->id,'status'=>$e->status];
            });
        } catch(ValidationException $e) {
            // The lifecycle commits denied QR/location events before throwing. Preserve those events.
            if(isset($e->errors()['location'])||isset($e->errors()['qr'])) $r->attributes->set('inspectra.api.denial_audited',true);
            return ApiFailure::response($e);
        }
    }
    private function execution(string $id): InspectionExecution
    {
        $e=InspectionExecution::query()->where('inspector_id',auth()->id())->findOrFail($id);
        // Web uses a session grant; API uses a distinct token/execution grant.
        return app(InspectionDraft::class)->authorized($e->id);
    }
    private function draftData(InspectionExecution $e): array
    {
        $answers=app(InspectionDraft::class)->load($e->id);
        $rev=ApiOperations::fingerprint([$e->id,$e->status,$answers]);
        foreach($answers as &$answer) if(is_array($answer)&&array_key_exists('data',$answer)) unset($answer['data']);
        unset($answer);
        $result=['execution_id'=>$e->id,'task_id'=>$e->task_id,'status'=>$e->status,'snapshot'=>$e->template_snapshot,'answers'=>(object)$answers,'revision'=>$rev];
        if(in_array('photo',array_column($e->template_snapshot['questions'],'type'),true)){
            $result['photo_available']=app(\App\Services\Field\FieldSettings::class)->canPhoto($e->tenant_id,$this->api()->policy());
        }
        return $result;
    }
    public function showExecution(string $tenant,string $execution): array
    {
        $this->inspector('write');return ['data'=>$this->draftData($this->execution($execution))];
    }
    private function lockRevision(string $execution,string $expected): InspectionExecution
    {
        $e=$this->execution($execution);
        $this->task($e->task_id,true);
        InspectionExecution::query()->whereKey($e->id)->lockForUpdate()->firstOrFail();
        $e=$this->execution($execution);
        $actual=$this->draftData($e)['revision'];
        if(!hash_equals($actual,$expected)) ApiFailure::fail(409,'stale_revision',['revision'=>$actual]);
        return $e;
    }
    public function draft(Request $r,string $tenant,string $execution): array
    {
        $this->inspector('write');
        if(!$r->isJson()) ApiFailure::fail(415,'json_required');
        $d=validator($r->json()->all(),['operation_id'=>'required|uuid','revision'=>'required|string|regex:/\A[a-f0-9]{64}\z/','answers'=>'present|array|max:250'])->validate();
        $this->execution($execution);
        return $this->operations()->perform($d['operation_id'],'draft',$execution,['revision'=>$d['revision'],'answers'=>$d['answers']],function()use($d,$execution){
            $e=$this->lockRevision($execution,$d['revision']);
            foreach($e->template_snapshot['questions'] as $q) if(in_array($q['type'],['photo','signature'],true)&&array_key_exists($q['id'],$d['answers'])) ApiFailure::fail(422,'use_evidence_endpoint');
            $result=app(InspectionDraft::class)->save($execution,$d['answers']);
            unset($result['values'],$result['findings']);
            return ['revision'=>$this->draftData($e)['revision'],'summary'=>$result];
        });
    }
    public function evidence(Request $r,string $tenant,string $execution,string $question): array
    {
        $this->inspector('write');
        if(!$r->isJson()) ApiFailure::fail(415,'json_required');
        $d=validator($r->json()->all(),['operation_id'=>'required|uuid','revision'=>'required|string|regex:/\A[a-f0-9]{64}\z/','image'=>'present|nullable|string|max:7000000'])->validate();
        $this->execution($execution);
        return $this->operations()->perform($d['operation_id'],'evidence',$execution,['revision'=>$d['revision'],'question'=>$question,'image_hash'=>$d['image']===null?null:hash('sha256',$d['image'])],function()use($d,$execution,$question){
            $e=$this->lockRevision($execution,$d['revision']);
            app(InspectionEvidence::class)->store($execution,$question,$d['image']);
            $state=$this->draftData($e);
            return ['revision'=>$state['revision'],'evidence'=>$state['answers']->{$question}??null,'photo_available'=>$state['photo_available']??null];
        });
    }
    public function submit(Request $r,string $tenant,string $execution): mixed
    {
        $this->inspector('write');$d=$this->locationInput($r,true);
        // On successful replay the execution is already submitted and the checklist grant has been consumed.
        $e=InspectionExecution::query()->where('inspector_id',auth()->id())->findOrFail($execution);
        $this->task($e->task_id);
        try {
            return $this->operations()->perform($d['operation_id'],'submit',$execution,['sample'=>$d['sample'],'qr'=>$d['qr']??'','revision'=>$d['revision']],function()use($d,$execution){
                $e=$this->lockRevision($execution,$d['revision']);
                app(InspectionSubmission::class)->submit($execution,$d['sample'],$d['qr']??'');
                $submission=DB::table('inspection_submissions')->where('tenant_id',$e->tenant_id)->where('execution_id',$execution)->orderByDesc('revision')->first();
                return ['execution_id'=>$execution,'submission_id'=>$submission->id,'submission_revision'=>(int)$submission->revision,'status'=>'submitted'];
            });
        } catch(ValidationException $e) {
            if(isset($e->errors()['location'])||isset($e->errors()['qr'])) $r->attributes->set('inspectra.api.denial_audited',true);
            return ApiFailure::response($e);
        }
    }
    private function findingData(object $f): array
    {
        return ['id'=>$f->id,'status'=>$f->status,'severity'=>$f->severity,'asset_code'=>$f->asset_code,'asset_name'=>$f->asset_name,'task_id'=>$f->task_id,'opened_at'=>$f->opened_at?->utc()->toIso8601String()];
    }
    public function findings(Request $r): array
    {
        \App\Services\LegacyInspectionModules::guard();
        $this->api()->authorize('findings.corrective');
        return $this->page($r,app(\App\Services\CorrectiveFindingRegistry::class)->query()->orderBy('corrective_findings.id'),fn($f)=>$this->findingData($f));
    }
    public function finding(string $tenant,string $finding): array
    {
        \App\Services\LegacyInspectionModules::guard();
        $this->api()->authorize('findings.corrective');
        $data=app(\App\Services\CorrectiveFindingRegistry::class)->detail($finding);
        return ['data'=>$this->findingData($data['finding'])];
    }
    private function workOrderData(object $o): array
    {
        return ['id'=>$o->id,'number'=>$o->number,'title'=>$o->title,'status'=>$o->status,'priority'=>$o->priority,'revision'=>(int)$o->revision,'assigned_user_id'=>(int)$o->assigned_user_id];
    }
    public function workOrders(): array
    {
        \App\Services\LegacyInspectionModules::guard();
        $this->api()->authorize('work_orders.core');$this->api()->authorize('inspections.execute');
        $orders=app(\App\Services\GroupedWorkOrders::class)->listing();
        return ['data'=>array_map(fn($o)=>$this->workOrderData($o),$orders),'meta'=>['limit'=>100]];
    }
    public function workOrder(string $tenant,string $order): array
    {
        \App\Services\LegacyInspectionModules::guard();
        $this->api()->authorize('work_orders.core');$this->api()->authorize('inspections.execute');
        $data=app(\App\Services\GroupedWorkOrders::class)->detail($order);
        return ['data'=>$this->workOrderData($data['order'])+['items'=>array_map(fn($i)=>['id'=>$i->id,'finding_id'=>$i->finding_id,'status'=>$i->status,'sla_state'=>$i->sla_state],$data['items'])]];
    }
}
