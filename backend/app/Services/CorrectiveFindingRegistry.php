<?php
namespace App\Services;
use App\Models\{CorrectiveFinding,InspectionTask};
use App\Tenancy\TenantPermissions;
use Illuminate\Database\Eloquent\Builder;
final class CorrectiveFindingRegistry {
 public function query(): Builder {
  app(TenantPermissions::class)->authorize('templates.view'); app(\App\Services\Saas\CommercialGate::class)->authorize('findings.corrective', 'read');
  return CorrectiveFinding::query()->select('corrective_findings.*','a.code as asset_code','a.name as asset_name','t.id as task_id','s.revision as revision','f.detail as source_detail','ar.name as area_name')
   ->join('inspection_findings as f',fn($j)=>$j->on('f.tenant_id','=','corrective_findings.tenant_id')->on('f.submission_id','=','corrective_findings.submission_id')->on('f.question_id','=','corrective_findings.question_id'))
   ->join('inspection_submissions as s',fn($j)=>$j->on('s.tenant_id','=','f.tenant_id')->on('s.id','=','f.submission_id'))
   ->join('inspection_executions as e',fn($j)=>$j->on('e.tenant_id','=','s.tenant_id')->on('e.id','=','s.execution_id'))
   ->join('inspection_tasks as t',fn($j)=>$j->on('t.tenant_id','=','e.tenant_id')->on('t.id','=','e.task_id'))
   ->join('assets as a',fn($j)=>$j->on('a.tenant_id','=','t.tenant_id')->on('a.id','=','t.asset_id'))
   ->join('areas as ar',fn($j)=>$j->on('ar.tenant_id','=','a.tenant_id')->on('ar.id','=','a.area_id'))
   ->whereIn('t.id',app(InspectionTaskAssignment::class)->visible(InspectionTask::query())->select('inspection_tasks.id'));
 }
 public function detail(string $id): array {
  $finding=$this->query()->where('corrective_findings.id',$id)->firstOrFail();
  return ['finding'=>$finding,'detail'=>json_decode($finding->source_detail,true,512,JSON_THROW_ON_ERROR)];
 }
}
