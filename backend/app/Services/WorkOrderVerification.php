<?php
namespace App\Services;
use App\Models\CorrectiveFinding;
use App\Tenancy\{TenantContext,TenantPermissions};
use Illuminate\Support\Facades\{DB,Validator};
use Illuminate\Support\Str;
final class WorkOrderVerification {
 private function q(string $table){return DB::table($table)->where('tenant_id',app(TenantContext::class)->id());}
 public function history(string $id): array {app(GroupedWorkOrders::class)->detail($id);return $this->q('work_order_reviews')->where('work_order_id',$id)->orderBy('created_at')->orderBy('id')->get()->all();}
 public function review(string $id,int $revision,array $ids,string $decision,string $notes,bool $confirmed): void {
 app(TenantPermissions::class)->authorize('inspections.verify'); app(\App\Services\Saas\CommercialGate::class)->authorize('work_orders.core', 'write');
 Validator::make(['ids'=>$ids,'decision'=>$decision,'notes'=>trim($notes),'confirmed'=>$confirmed],['ids'=>'required|array|min:1|max:100','ids.*'=>'required|ulid|distinct:ignore_case','decision'=>'required|in:verify,return','notes'=>'required|string|max:2000','confirmed'=>'accepted'])->validate();
 DB::transaction(function()use($id,$revision,$ids,$decision,$notes){
 app(TenantPermissions::class)->authorize('inspections.verify'); app(\App\Services\Saas\CommercialGate::class)->authorize('work_orders.core', 'write');$tenant=app(TenantContext::class)->id();$o=$this->q('work_orders')->where('id',$id)->lockForUpdate()->first();abort_unless($o,404);abort_if((int)$o->assigned_user_id===(int)auth()->id(),403,'Independent reviewer required.');abort_unless((int)$o->revision===$revision&&in_array($o->status,['pending_verification','in_progress'],true),409);
 $items=$this->q('work_order_items')->where('work_order_id',$id)->whereIn('id',$ids)->orderBy('finding_id')->lockForUpdate()->get();abort_unless($items->count()===count($ids),404);$now=now('UTC');
 foreach($items as $i){$f=CorrectiveFinding::query()->whereKey($i->finding_id)->lockForUpdate()->firstOrFail();abort_unless($f->status==='open'&&$i->status==='remediated',409);$p=$this->q('finding_action_plans')->where('finding_id',$f->id)->orderByDesc('revision')->first();$risk=$this->q('finding_risk_assessments')->where('finding_id',$f->id)->max('revision');abort_unless($p&&$p->id===$i->approved_plan_id&&(int)$p->risk_revision===(int)$risk&&$this->q('finding_action_plan_approvals')->where('plan_id',$p->id)->exists(),409,'Approved plan outdated.');
 $ev=app(WorkOrderEvidence::class);if($decision==='verify'){foreach(['before','after'] as $kind)$ev->requirePhase($id,$i->id,$kind);}
 $manifest=$this->q('work_order_evidence')->where('work_order_id',$id)->where('item_id',$i->id)->where('attempt',$i->attempt)->get(['id','kind','sha256','actor_id','created_at'])->all();
 $this->q('work_order_reviews')->insert(['id'=>(string)Str::ulid(),'tenant_id'=>$tenant,'work_order_id'=>$id,'item_id'=>$i->id,'attempt'=>$i->attempt,'reviewer_id'=>auth()->id(),'decision'=>$decision,'notes'=>trim($notes),'manifest'=>json_encode(['plan_id'=>$p->id,'acceptance_criteria'=>$p->acceptance_criteria,'remediated_at'=>$i->remediated_at,'evidence'=>$manifest],JSON_THROW_ON_ERROR),'created_at'=>$now]);
 $next=$decision==='verify'?'verified':'assigned';$changes=['status'=>$next];if($decision==='return')$changes+=['attempt'=>$i->attempt+1,'remediated_at'=>null,'sla_breached_at'=>$i->sla_breached_at??($i->due_at&&$now->gt(\Illuminate\Support\Carbon::parse($i->due_at,'UTC'))?$i->due_at:null)];else $this->q('corrective_findings')->where('id',$f->id)->update(['status'=>'closed','updated_at'=>$now]);
 $this->q('work_order_items')->where('id',$i->id)->update($changes);$this->q('work_order_item_events')->insert(['id'=>(string)Str::ulid(),'tenant_id'=>$tenant,'work_order_id'=>$id,'item_id'=>$i->id,'actor_id'=>auth()->id(),'from_status'=>'remediated','to_status'=>$next,'notes'=>trim($notes),'created_at'=>$now]);}
 $q=$this->q('work_order_items')->where('work_order_id',$id);$status=!(clone $q)->where('status','!=','verified')->exists()?'completed':((clone $q)->whereIn('status',['assigned','in_progress'])->exists()?'in_progress':'pending_verification');$this->q('work_orders')->where('id',$id)->update(['status'=>$status,'revision'=>$revision+1,'updated_at'=>$now]);$this->q('work_order_events')->insert(['id'=>(string)Str::ulid(),'tenant_id'=>$tenant,'work_order_id'=>$id,'actor_id'=>auth()->id(),'assigned_user_id'=>$o->assigned_user_id,'event'=>$status==='completed'?'completed':($decision==='return'?'rework':'verified'),'notes'=>trim($notes),'created_at'=>$now]);
 },3);
 }
}
