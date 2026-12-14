<?php
namespace App\Services;
use App\Models\{InspectionTask,Asset,AssetQrIdentity};
use App\Tenancy\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
final class InspectionQrVerification {
 public function record(InspectionTask $task,string $payload, bool $submit=false): ?string {
  return DB::transaction(function() use($task,$payload,$submit){
   $task=InspectionTask::query()->lockForUpdate()->findOrFail($task->id);
   abort_unless(app(InspectionExecutionLifecycle::class)->canOpen($task),403);
   $tenant=app(TenantContext::class)->id();
   $policy=DB::table('tenants')->where('id',$tenant)->lockForUpdate()->value('inspection_qr_policy');
   abort_unless(in_array($policy,['standard','location_only'],true),409);
   if ($policy==='standard' || $payload!=='') app(\App\Services\Saas\CommercialGate::class)->authorize('inspections.qr', 'write');
   $asset=Asset::query()->lockForUpdate()->findOrFail($task->asset_id);
   $identity=AssetQrIdentity::query()->where('asset_id',$asset->id)->lockForUpdate()->first();
   $reason=null;
   if(!$asset->is_active) $reason='inactive_asset';
   elseif($policy==='standard'||$payload!=='') {
    if($payload==='') $reason='qr_required';
    elseif(!($parsed=AssetQrPayload::parse($payload))) $reason='invalid_qr';
    elseif(!$identity||$identity->revoked_at||!AssetQrPayload::matches($parsed,(string)$identity->id,$identity->token)) $reason='qr_mismatch_or_revoked';
   }
   DB::table('inspection_qr_events')->insert(['id'=>(string)Str::ulid(),'tenant_id'=>$tenant,'task_id'=>$task->id,'inspector_id'=>auth()->id(),'event_type'=>$submit?'submit':($task->status==='pending'?'start':'resume'),'policy'=>$policy,'result'=>$reason?'denied':($payload===''?'skipped':'allowed'),'reason'=>$reason,'received_at'=>now('UTC')]);
   return $reason;
  },3);
 }
}
