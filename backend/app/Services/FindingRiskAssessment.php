<?php
namespace App\Services;
use App\Models\CorrectiveFinding;
use App\Tenancy\TenantPermissions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Validator;
final class FindingRiskAssessment {
 public static function severity(int $score): string {return match(true){$score>=20=>'critical',$score>=12=>'high',$score>=5=>'medium',default=>'low'};}
 public function history(string $id): array {
 $f=app(CorrectiveFindingRegistry::class)->detail($id)['finding'];
 return DB::table('finding_risk_assessments')->where('tenant_id',$f->tenant_id)->where('finding_id',$f->id)->orderByDesc('revision')->get()->all();
 }
 public function classify(string $id,mixed $likelihood,mixed $impact,mixed $notes,int $expectedRevision): void {
 app(TenantPermissions::class)->authorize('inspections.verify'); app(\App\Services\Saas\CommercialGate::class)->authorize('findings.risk', 'write');
 $data=Validator::make(['likelihood'=>$likelihood,'impact'=>$impact,'notes'=>is_string($notes)?trim($notes):$notes],['likelihood'=>'required|integer|between:1,5','impact'=>'required|integer|between:1,5','notes'=>'required|string|max:2000'])->validate();
 DB::transaction(function()use($id,$data,$expectedRevision){
 $f=CorrectiveFinding::query()->whereKey($id)->lockForUpdate()->firstOrFail();
 app(TenantPermissions::class)->authorize('inspections.verify'); app(\App\Services\Saas\CommercialGate::class)->authorize('findings.risk', 'write');
 abort_unless($f->status==='open',409);
 abort_if(DB::table('work_order_items')->where('tenant_id',$f->tenant_id)->where('finding_id',$f->id)->exists(),409,'Finding already assigned to a work order.');
 $key=['tenant_id'=>$f->tenant_id,'finding_id'=>$f->id];
 $revision=(int)DB::table('finding_risk_assessments')->where($key)->max('revision');abort_unless($revision===$expectedRevision,409,'Risk assessment changed. Reload the page.');
 $l=(int)$data['likelihood'];$i=(int)$data['impact'];$score=$l*$i;$severity=self::severity($score);$now=now('UTC');
 DB::table('finding_risk_assessments')->insert($key+['id'=>(string)Str::ulid(),'revision'=>$revision+1,'likelihood'=>$l,'impact'=>$i,'score'=>$score,'severity'=>$severity,'notes'=>$data['notes'],'classified_by'=>auth()->id(),'classified_at'=>$now]);
 DB::table('corrective_findings')->where('tenant_id',$f->tenant_id)->where('id',$f->id)->update(['severity'=>$severity,'updated_at'=>$now]);
 },3);
 }
}
