<?php
namespace App\Http\Controllers\Api;

use App\Services\InspectionFollowUp;
use App\Services\Api\{ApiOperations,ApiFailure};
use Illuminate\Http\Request;

final class FollowUpController {
    public function index(Request $r): array {
        $service=app(InspectionFollowUp::class);
        $d=$r->validate(['page'=>'sometimes|integer|min:1|max:10000','per_page'=>'sometimes|integer|min:1|max:100','status'=>'sometimes|in:open,closed']);
        $page=(int)($d['page']??1);$size=(int)($d['per_page']??25);
        $rows=$service->query()->when(isset($d['status']),fn($q)=>$q->where('corrective_findings.status',$d['status']))
            ->orderByDesc('corrective_findings.opened_at')->orderByDesc('corrective_findings.id')->offset(($page-1)*$size)->limit($size+1)->get();
        return ['data'=>$rows->take($size)->map(fn($f)=>$service->data($f))->values()->all(),'meta'=>['page'=>$page,'per_page'=>$size,'has_more'=>$rows->count()>$size]];
    }
    public function inspectors(): array {
        $result=[];
        foreach(app(InspectionFollowUp::class)->inspectors() as $id=>$name) $result[]=['id'=>(int)$id,'name'=>$name];
        return ['data'=>$result];
    }
    public function show(string $tenant,string $finding): array {
        $s=app(InspectionFollowUp::class);
        return ['data'=>$s->data($s->record($finding),true)];
    }
    public function repair(Request $r,string $tenant,string $finding): array {
        $s=app(InspectionFollowUp::class);abort_unless($s->canRepair(),403);$s->record($finding);
        if(!$r->isJson()) ApiFailure::fail(415,'json_required');
        $d=$r->validate(['operation_id'=>'required|uuid','note'=>'required|string|max:2000']);
        return app(ApiOperations::class)->perform($d['operation_id'],'followup.repair',$finding,['note'=>$d['note']],fn()=>$s->markRepaired($finding,$d['note']));
    }
    public function reinspect(Request $r,string $tenant,string $finding): array {
        $s=app(InspectionFollowUp::class);abort_unless($s->canRequest(),403);$s->record($finding);
        if(!$r->isJson()) ApiFailure::fail(415,'json_required');
        $d=$r->validate(['operation_id'=>'required|uuid','note'=>'required|string|max:2000','inspector_id'=>'required|integer|min:1']);
        return app(ApiOperations::class)->perform($d['operation_id'],'followup.reinspect',$finding,['note'=>$d['note'],'inspector_id'=>(int)$d['inspector_id']],fn()=>$s->requestReinspection($finding,(int)$d['inspector_id'],$d['note']));
    }
}
