<?php
namespace App\Services;
use App\Models\{InspectionTask,InspectionExecution,InspectionLocationEvent};
use App\Tenancy\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
final class InspectionLocationValidation {
 // Standalone audit boundary: callers must not wrap denied attempts in a rolled-back transaction.
 public function record(string $taskId,string $event,array $sample): InspectionLocationEvent {
  abort_unless(in_array($event,['start','resume','submit'],true),422);
  return DB::transaction(function() use($taskId,$event,$sample) {
   $tenant=app(TenantContext::class)->id(); $task=InspectionTask::query()->lockForUpdate()->findOrFail($taskId);
   abort_unless(app(InspectionExecutionLifecycle::class)->canOpen($task),403);
   app(\App\Services\Saas\CommercialGate::class)->authorize('inspections.geofence', 'write');
   abort_unless($event==='start' ? $task->status==='pending' : $task->status==='in_progress',409);
   $execution=InspectionExecution::query()->where('task_id',$taskId)->first();
   if($event!=='start') abort_unless($execution && (int)$execution->inspector_id===(int)auth()->id() && $execution->status==='in_progress',409);
   $g=app(GeofenceResolver::class)->resolve($task->asset_id);
   $number=static function($v,$min,$max): ?float { return (is_int($v)||is_float($v)) && is_finite((float)$v) && $v>=$min && $v<=$max ? (float)$v : null; };
   $lat=$number($sample['latitude']??null,-90,90); $lon=$number($sample['longitude']??null,-180,180); $accuracy=$number($sample['accuracy_meters']??null,0.001,1000000);
   $mock=is_bool($sample['is_mock_location']??null)?$sample['is_mock_location']:null;
   $now=now('UTC'); $captured=null;
   try { $raw=$sample['captured_at']??null; if(is_string($raw)&&preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:\.\d{1,6})?(?:Z|[+-]\d{2}:\d{2})$/D',$raw)) { $parsed=new \DateTimeImmutable($raw); $errors=\DateTimeImmutable::getLastErrors(); if(!$errors||(!$errors['warning_count']&&!$errors['error_count'])) $captured=$parsed->setTimezone(new \DateTimeZone('UTC')); } } catch(\Exception) {}
   $distance=$g && $lat!==null && $lon!==null ? app(GeofenceDistance::class)->meters($g->latitude,$g->longitude,$lat,$lon):null;
   $reason=match(true) {
    $lat===null||$lon===null||$accuracy===null=>'invalid_sample',
    !$captured||$captured->getTimestamp()<$now->timestamp-120||$captured->getTimestamp()>$now->timestamp+15=>'stale_sample',
    $mock===true=>'mock_location', !$g=>'geofence_missing', $accuracy>$g->max_accuracy_meters=>'poor_accuracy', $distance+$accuracy>$g->radius_meters=>'outside_geofence', default=>null,
   };
   $id=(string)Str::ulid();
   DB::table('inspection_location_events')->insert(['id'=>$id,'tenant_id'=>$tenant,'task_id'=>$taskId,'execution_id'=>$execution?->id,'inspector_id'=>auth()->id(),'event_type'=>$event,'latitude'=>$lat,'longitude'=>$lon,'accuracy_meters'=>$accuracy,'distance_meters'=>$distance,'geofence_snapshot'=>$g?json_encode($g->only(['id','site_id','building_id','area_id','asset_id','latitude','longitude','radius_meters','max_accuracy_meters']),JSON_THROW_ON_ERROR):null,'is_mock_location'=>$mock,'validation_result'=>$reason?'denied':'allowed','rejection_reason'=>$reason,'captured_at'=>$captured && $captured->format('Y')>='1000' && $captured->format('Y')<='9999'?$captured->format('Y-m-d H:i:s'):null,'received_at'=>$now->format('Y-m-d H:i:s')]);
   return InspectionLocationEvent::query()->findOrFail($id);
  },3);
 }
}
