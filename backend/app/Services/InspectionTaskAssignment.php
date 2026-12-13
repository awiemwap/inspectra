<?php
namespace App\Services;
use App\Models\{InspectionTask,TenantMembership};
use App\Tenancy\{TenantContext,TenantPermissions};
use App\Enums\{MembershipStatus,TenantRole};
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\Database\Eloquent\Builder;
final class InspectionTaskAssignment {
 public function visible(Builder $query): Builder {
  app(TenantPermissions::class)->authorize('templates.view');
  $tenant=app(TenantContext::class)->id();
  $query->where('inspection_tasks.tenant_id',$tenant);
  if (!app(TenantPermissions::class)->allows('schedules.manage', 'read') && !app(TenantPermissions::class)->allows('reports.view')) $query->where('assigned_user_id',auth()->id());
  return $query;
 }
 public function options(): array {
  app(TenantPermissions::class)->authorize('schedules.manage');
  return TenantMembership::query()->where('tenant_id',app(TenantContext::class)->id())->where('status',MembershipStatus::Active->value)->where('role',TenantRole::Inspector->value)->with('user')->get()->mapWithKeys(fn($m)=>[$m->user_id=>$m->user->name.' ('.$m->user->email.')'])->all();
 }
 public function assign(string $id, ?int $userId): InspectionTask {
  app(TenantPermissions::class)->authorize('schedules.manage');
  return DB::transaction(function() use($id,$userId){
   $task=InspectionTask::query()->lockForUpdate()->findOrFail($id);
   app(TenantPermissions::class)->authorize('schedules.manage');
   abort_unless($task->status==='pending',403);
   if ($userId!==null && !TenantMembership::query()->where('tenant_id',app(TenantContext::class)->id())->where('user_id',$userId)->where('status',MembershipStatus::Active->value)->where('role',TenantRole::Inspector->value)->lockForUpdate()->first()) throw ValidationException::withMessages(['assigned_user_id'=>'Inspector must have active membership in this tenant.']);
   $task->assigned_user_id=$userId; $task->saveOrFail(); return $task;
  });
 }
}
