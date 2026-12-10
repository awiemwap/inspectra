<?php
namespace App\Services;
use App\Models\{InspectionSchedule,InspectionTask,ScheduleAsset,Asset};
use App\Tenancy\TenantPermissions;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Support\Facades\DB;
final class InspectionTaskGenerator {
 public function run(string $scheduleId, DateTimeImmutable $until, int $limit=30): array {
  app(TenantPermissions::class)->authorize('schedules.manage');
  if($limit<1 || $limit>100) throw new \InvalidArgumentException('Invalid occurrence limit.');
  $result=['created'=>0,'existing'=>0,'occurrences'=>0,'blocked'=>false];
  for($i=0;$i<$limit;$i++) {
   $step=DB::transaction(function() use($scheduleId,$until){
    app(TenantPermissions::class)->authorize('schedules.manage');
    $s=InspectionSchedule::query()->lockForUpdate()->findOrFail($scheduleId);
    if(!$s->is_active) return ['stop'=>true];
    $a=$s->assignment()->lockForUpdate()->firstOrFail();
    $type=$a->assetType()->lockForUpdate()->firstOrFail();
    $v=$a->version()->lockForUpdate()->firstOrFail();
    if(!$a->is_active || !$type->is_active || $v->status!=='published') return ['stop'=>true,'blocked'=>true];
    $engine=app(InspectionRecurrence::class);
    $cursor=$s->next_run_at;
    $due=$cursor ? $engine->next($s, new DateTimeImmutable($s->getRawOriginal('next_run_at'),new DateTimeZone('UTC'))) : $engine->occurrence($s,0);
    // Null cursor after completion is distinguished by generation_completed_at.
    if($s->generation_completed_at) return ['stop'=>true];
    if(!$due || $due>$until) {
     $s->next_run_at=$due?->format('Y-m-d H:i:s');
     if(!$due) $s->generation_completed_at=now('UTC')->format('Y-m-d H:i:s');
     $s->saveOrFail(); return ['stop'=>true];
    }
    $links=ScheduleAsset::query()->where('schedule_id',$s->id)->orderBy('asset_id')->lockForUpdate()->get();
    if($links->isEmpty()) return ['stop'=>true,'blocked'=>true];
    $created=0;$existing=0;
    $default=$s->default_inspector_id;
    if($default!==null && !app(AutomaticInspectionAssignment::class)->activeInspector((int)$default)) $default=null;
    foreach($links as $link){
     $asset=Asset::query()->lockForUpdate()->findOrFail($link->asset_id);
     if(!$asset->is_active || $asset->asset_type_id!==$a->asset_type_id) continue;
     $key=['schedule_id'=>$s->id,'asset_id'=>$asset->id,'due_at'=>$due->format('Y-m-d H:i:s')];
     if(InspectionTask::query()->where($key)->exists()){ $existing++; continue; }
      $task=InspectionTask::create($key+['version_id'=>$v->id]); if($default!==null) app(InspectionTaskAssignment::class)->assign($task->id,(int)$default); $created++;
    }
    if(!$created && !$existing) return ['stop'=>true,'blocked'=>true];
    $next=$engine->next($s,$due->modify('+1 second'));
    $s->next_run_at=$next?->format('Y-m-d H:i:s');
    if(!$next) $s->generation_completed_at=now('UTC')->format('Y-m-d H:i:s');
    $s->saveOrFail();
    return ['stop'=>false,'created'=>$created,'existing'=>$existing];
   },3);
   if($step['stop']) { $result['blocked']=$step['blocked']??false; break; }
   $result['created']+=$step['created']; $result['existing']+=$step['existing']; $result['occurrences']++;
  }
  return $result;
 }
}
