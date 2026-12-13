<?php
namespace App\Services;
use App\Models\CorrectiveFinding;
use App\Tenancy\TenantPermissions;
use Illuminate\Support\Facades\{DB,Validator};
use Illuminate\Support\Str;
final class FindingActionPlanning {
 public const FIELDS=['root_cause','immediate_action','corrective_action','preventive_action','acceptance_criteria'];
 private function plans($f){return DB::table('finding_action_plans')->where('tenant_id',$f->tenant_id)->where('finding_id',$f->id);}
 private function risk($f): int{return (int)DB::table('finding_risk_assessments')->where('tenant_id',$f->tenant_id)->where('finding_id',$f->id)->max('revision');}
 public function history(string $id): array {
 $f=app(CorrectiveFindingRegistry::class)->detail($id)['finding'];
 return $this->plans($f)->orderByDesc('revision')->get()->map(function($p){$p->approval=DB::table('finding_action_plan_approvals')->where('tenant_id',$p->tenant_id)->where('plan_id',$p->id)->first();return $p;})->all();
 }
 public function save(string $id,array $input,int $expectedRevision,int $expectedRisk): void {
 app(TenantPermissions::class)->authorize('inspections.verify'); app(\App\Services\Saas\CommercialGate::class)->authorize('findings.corrective', 'write');
 $data=[];$rules=[];foreach(self::FIELDS as $field){$v=$input[$field]??null;$data[$field]=is_string($v)?trim($v):$v;$rules[$field]='required|string|max:2000';}
 $data=Validator::make($data,$rules)->validate();
 DB::transaction(function()use($id,$data,$expectedRevision,$expectedRisk){
 $f=CorrectiveFinding::query()->whereKey($id)->lockForUpdate()->firstOrFail();app(TenantPermissions::class)->authorize('inspections.verify'); app(\App\Services\Saas\CommercialGate::class)->authorize('findings.corrective', 'write');abort_unless($f->status==='open',409);
 abort_if(DB::table('work_order_items')->where('tenant_id',$f->tenant_id)->where('finding_id',$f->id)->exists(),409,'Finding already assigned to a work order.');
 $risk=$this->risk($f);$revision=(int)$this->plans($f)->max('revision');abort_unless($risk>0&&$risk===$expectedRisk&&$revision===$expectedRevision,409,'Risk or plan changed. Reload the page.');
 DB::table('finding_action_plans')->insert($data+['id'=>(string)Str::ulid(),'tenant_id'=>$f->tenant_id,'finding_id'=>$f->id,'revision'=>$revision+1,'risk_revision'=>$risk,'created_by'=>auth()->id(),'created_at'=>now('UTC')]);
 },3);
 }
 public function approve(string $id,int $expectedRevision,int $expectedRisk): void {
 app(TenantPermissions::class)->authorize('inspections.verify'); app(\App\Services\Saas\CommercialGate::class)->authorize('findings.corrective', 'write');
 DB::transaction(function()use($id,$expectedRevision,$expectedRisk){
 $f=CorrectiveFinding::query()->whereKey($id)->lockForUpdate()->firstOrFail();app(TenantPermissions::class)->authorize('inspections.verify'); app(\App\Services\Saas\CommercialGate::class)->authorize('findings.corrective', 'write');abort_unless($f->status==='open',409);
 abort_if(DB::table('work_order_items')->where('tenant_id',$f->tenant_id)->where('finding_id',$f->id)->exists(),409,'Finding already assigned to a work order.');
 $p=$this->plans($f)->orderByDesc('revision')->first();$risk=$this->risk($f);
 abort_unless($p&&(int)$p->revision===$expectedRevision&&(int)$p->risk_revision===$risk&&$risk===$expectedRisk,409,'Plan or risk changed. Reload and revise.');
 abort_if((int)$p->created_by===(int)auth()->id(),403,'Independent approver required.');
 $key=['tenant_id'=>$f->tenant_id,'plan_id'=>$p->id];abort_if(DB::table('finding_action_plan_approvals')->where($key)->exists(),409,'Already approved.');
 DB::table('finding_action_plan_approvals')->insert($key+['id'=>(string)Str::ulid(),'approved_by'=>auth()->id(),'approved_at'=>now('UTC')]);
 },3);
 }
}
