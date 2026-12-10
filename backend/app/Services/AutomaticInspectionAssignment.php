<?php
namespace App\Services;
use App\Models\{InspectionTask,TenantMembership};
use App\Enums\{MembershipStatus,TenantRole};
use App\Tenancy\{TenantContext,TenantPermissions};
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
final class AutomaticInspectionAssignment {
 public function activeInspector(int $id): bool {
  app(TenantPermissions::class)->authorize('schedules.manage');
  return TenantMembership::query()->where('tenant_id',app(TenantContext::class)->id())->where('user_id',$id)->where('status',MembershipStatus::Active->value)->where('role',TenantRole::Inspector->value)->lockForUpdate()->first()!==null;
 }
 public function distribute(array $ids,array $users,string $strategy): array {
  app(TenantPermissions::class)->authorize('schedules.manage');
  validator(compact('ids','users','strategy'),['ids'=>'required|array|min:1|max:500','ids.*'=>'required|string|size:26|distinct','users'=>'required|array|min:1|max:50','users.*'=>'required|integer|min:1|distinct','strategy'=>'required|in:equal,workload,location'])->validate();
  $users=array_map('intval',$users); if(count(array_unique($users))!==count($users)) throw ValidationException::withMessages(['users'=>'Duplicate inspectors.']); sort($users,SORT_NUMERIC); sort($ids,SORT_STRING);
  return DB::transaction(function()use($ids,$users,$strategy){
   foreach($users as $id) if(!$this->activeInspector($id)) throw ValidationException::withMessages(['users'=>'Select active inspectors in this tenant.']);
   $tasks=InspectionTask::query()->whereIn('id',$ids)->orderBy('id')->lockForUpdate()->get();
   if($tasks->count()!==count($ids)||$tasks->contains(fn($t)=>$t->status!=='pending'||$t->assigned_user_id!==null)) throw ValidationException::withMessages(['ids'=>'Select only pending unassigned tasks in this tenant.']);
   $counts=array_fill_keys($users,0); $load=$counts;
   if($strategy==='workload'||$strategy==='location') foreach($users as $id) $load[$id]=InspectionTask::query()->where('status','pending')->where('assigned_user_id',$id)->count();
   $groups=$strategy==='location'?$tasks->load('asset')->groupBy(fn($t)=>$t->asset->area_id)->sortKeys():$tasks->map(fn($t)=>collect([$t]));
   foreach($groups as $group){ $chosen=$users[0]; foreach($users as $id) if($load[$id]<$load[$chosen]) $chosen=$id;
    foreach($group as $task){app(InspectionTaskAssignment::class)->assign($task->id,$chosen);$counts[$chosen]++;$load[$chosen]++;}
   }
   return $counts;
  },3);
 }
}
