<?php
namespace App\Services;
use App\Tenancy\{TenantContext,TenantPermissions};
use App\Models\CorrectiveFinding;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
final class WorkOrderEvidence {
 private function query(){return DB::table('work_order_evidence')->where('tenant_id',app(TenantContext::class)->id());}
 public function store(string $order,string $item,int $revision,string $kind,string $data): void {
 app(TenantPermissions::class)->authorize('inspections.perform'); app(\App\Services\Saas\CommercialGate::class)->authorize('work_orders.core', 'write');abort_unless(in_array($kind,['before','after'],true),422);
 DB::transaction(function()use($order,$item,$revision,$kind,$data){
 app(TenantPermissions::class)->authorize('inspections.perform'); app(\App\Services\Saas\CommercialGate::class)->authorize('work_orders.core', 'write');$tenant=app(TenantContext::class)->id();$quota=app(\App\Services\Saas\StorageQuota::class);if($quota::enabled())$quota->lock($tenant);$o=DB::table('work_orders')->where('tenant_id',$tenant)->where('id',$order)->lockForUpdate()->first();abort_unless($o&&(int)$o->assigned_user_id===(int)auth()->id(),403);abort_unless($o->status==='in_progress'&&(int)$o->revision===$revision,409);
 $i=DB::table('work_order_items')->where('tenant_id',$tenant)->where('work_order_id',$order)->where('id',$item)->lockForUpdate()->first();abort_unless($i,404);abort_unless($i->status===($kind==='before'?'assigned':'in_progress'),409);
 $f=CorrectiveFinding::query()->whereKey($i->finding_id)->lockForUpdate()->firstOrFail();$p=DB::table('finding_action_plans')->where('tenant_id',$tenant)->where('finding_id',$f->id)->orderByDesc('revision')->first();$risk=DB::table('finding_risk_assessments')->where('tenant_id',$tenant)->where('finding_id',$f->id)->max('revision');abort_unless($f->status==='open'&&$p&&$p->id===$i->approved_plan_id&&(int)$p->risk_revision===(int)$risk&&DB::table('finding_action_plan_approvals')->where('tenant_id',$tenant)->where('plan_id',$p->id)->exists(),409);
 abort_if($this->query()->where('item_id',$item)->where('kind',$kind)->where('attempt',$i->attempt)->count()>=3,422,'Maximum three photos per phase.');$v=app(InspectionEvidence::class)->encode($data,'photo');abort_if($this->query()->where('item_id',$item)->where('sha256',$v['sha256'])->exists(),422,'Duplicate image.');
 $quota->check($tenant,0,$v['bytes'],'work_orders.core');
 $this->query()->insert(['id'=>(string)Str::ulid(),'tenant_id'=>$tenant,'work_order_id'=>$order,'item_id'=>$item,'actor_id'=>auth()->id(),'kind'=>$kind,'attempt'=>$i->attempt,'data'=>$v['data'],'sha256'=>$v['sha256'],'bytes'=>$v['bytes'],'width'=>$v['width'],'height'=>$v['height'],'created_at'=>now('UTC')]);DB::table('work_orders')->where('tenant_id',$tenant)->where('id',$order)->update(['revision'=>$revision+1,'updated_at'=>now('UTC')]);},3);
 }
 public function requirePhase(string $order,string $item,string $kind): void { app(GroupedWorkOrders::class)->detail($order);abort_unless(in_array($kind,['before','after'],true),422);$attempt=DB::table('work_order_items')->where('tenant_id',app(TenantContext::class)->id())->where('work_order_id',$order)->where('id',$item)->value('attempt');abort_unless($attempt!==null,404);$rows=$this->query()->where('work_order_id',$order)->where('item_id',$item)->where('kind',$kind)->where('attempt',$attempt)->get();if($rows->isEmpty())throw ValidationException::withMessages(['evidence'=>"Missing $kind evidence for item $item."]);foreach($rows as $r){$raw=base64_decode($r->data,true);abort_unless($raw!==false&&strlen($raw)===(int)$r->bytes&&hash_equals($r->sha256,hash('sha256',$raw)),409,'Evidence integrity failure.');}}
 public function listing(string $order): array {app(GroupedWorkOrders::class)->detail($order);return $this->query()->where('work_order_id',$order)->orderBy('created_at')->get(['id','item_id','kind','attempt','actor_id','sha256','bytes','width','height','created_at'])->all();}
 public function photo(string $order,string $id): string {app(GroupedWorkOrders::class)->detail($order);$r=$this->query()->where('work_order_id',$order)->where('id',$id)->first();abort_unless($r,404);$raw=base64_decode($r->data,true);abort_unless($raw!==false&&strlen($raw)===(int)$r->bytes&&hash_equals($r->sha256,hash('sha256',$raw)),409);return 'data:image/jpeg;base64,'.$r->data;}
}
