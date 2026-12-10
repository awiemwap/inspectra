<?php
namespace App\Services;
use App\Tenancy\TenantPermissions;
use Illuminate\Support\Facades\DB;
final class BulkInspectionTasks {
 private function execute(array $ids, callable $operation): int {
  app(TenantPermissions::class)->authorize('schedules.manage');
  validator(['ids'=>$ids],['ids'=>'required|array|min:1|max:500','ids.*'=>'required|string|distinct|size:26'])->validate();
  sort($ids,SORT_STRING);
  return DB::transaction(function() use($ids,$operation){
   app(TenantPermissions::class)->authorize('schedules.manage');
   foreach($ids as $id) $operation($id);
   return count($ids);
  },3);
 }
 public function assign(array $ids, ?int $user): int {return $this->execute($ids,fn($id)=>app(InspectionTaskAssignment::class)->assign($id,$user));}
 public function cancel(array $ids,string $reason): int {return $this->execute($ids,fn($id)=>app(ManualInspectionTasks::class)->cancel($id,$reason));}
 public function create(array $ids,array $data): int {return $this->execute($ids,fn($id)=>app(ManualInspectionTasks::class)->create(['asset_id'=>$id]+$data));}
}
