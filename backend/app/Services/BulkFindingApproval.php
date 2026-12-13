<?php
namespace App\Services;
use App\Models\CorrectiveFinding;
use App\Tenancy\TenantPermissions;
use Illuminate\Support\Facades\{DB,Validator};
final class BulkFindingApproval {
 public function preview(array $ids): array {
  $rows=app(BulkFindingPlanning::class)->preview($ids);
  foreach($rows as &$row){
   $p=app(FindingActionPlanning::class)->history($row['id'])[0]??null;
   abort_unless((int)($p->revision??0)===(int)$row['plan'],409,'Plan changed. Reload preview.');
   $row['eligibility']=!$p?'No plan':((int)$p->risk_revision!==$row['risk']?'Outdated risk':($p->approval?'Already approved':((int)$p->created_by===(int)auth()->id()?'Self approval':'Eligible')));
   $row['content']=$p?array_intersect_key((array)$p,array_flip(FindingActionPlanning::FIELDS)):[];
  } unset($row); return $rows;
 }
 public function groups(array $rows,string $by): array {
  abort_unless(in_array($by,['reason','area','severity'],true),422);
  $groups=[]; foreach($rows as $r){$key=(string)($r[$by]??'Unknown');$groups[$key][]=$r['id'];} ksort($groups); return $groups;
 }
 public function approve(array $rows,bool $confirmed): int {
  app(TenantPermissions::class)->authorize('inspections.verify');
  app(\App\Services\Saas\CommercialGate::class)->authorize('findings.corrective', 'write');
  Validator::make(compact('rows','confirmed'),['rows'=>'required|array|min:1|max:100','rows.*.id'=>'required|string|ulid|distinct:ignore_case','rows.*.risk'=>'required|integer|min:1','rows.*.plan'=>'required|integer|min:1','confirmed'=>'accepted'])->validate();
  usort($rows,fn($a,$b)=>strcmp($a['id'],$b['id']));
  return DB::transaction(function()use($rows){
   app(TenantPermissions::class)->authorize('inspections.verify'); app(\App\Services\Saas\CommercialGate::class)->authorize('findings.corrective', 'write');
   foreach($rows as $r){$f=CorrectiveFinding::query()->whereKey($r['id'])->lockForUpdate()->firstOrFail();abort_unless($f->status==='open',409);}
   foreach($rows as $r)app(FindingActionPlanning::class)->approve($r['id'],(int)$r['plan'],(int)$r['risk']);
   return count($rows);
  },3);
 }
}
