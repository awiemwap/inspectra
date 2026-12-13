<?php
namespace App\Services;

use App\Models\CorrectiveFinding;
use App\Tenancy\TenantPermissions;
use Illuminate\Support\Facades\{DB, Validator};

final class BulkFindingPlanning
{
    public const LIMIT = 100;

    public function preview(array $ids): array
    {
        app(TenantPermissions::class)->authorize('inspections.verify');
        Validator::make(['ids'=>$ids], ['ids'=>'required|array|min:1|max:100','ids.*'=>'required|string|ulid|distinct:ignore_case'])->validate();
        sort($ids, SORT_STRING);
        $rows=[];
        foreach ($ids as $id) {
            $data=app(CorrectiveFindingRegistry::class)->detail($id);
            $f=$data['finding'];
            abort_unless($f->status==='open',409,'Only open findings may be processed.');
            $key=['tenant_id'=>$f->tenant_id,'finding_id'=>$f->id];
            $rows[]=['id'=>$f->id,'asset'=>$f->asset_code,'area'=>$f->area_name,'question'=>$data['detail']['label']??'', 'reason'=>$data['detail']['reason']??'', 'severity'=>$f->severity,
                'risk'=>(int)DB::table('finding_risk_assessments')->where($key)->max('revision'),
                'plan'=>(int)DB::table('finding_action_plans')->where($key)->max('revision')];
        }
        return $rows;
    }

    public function apply(array $rows, string $mode, array $input): int
    {
        app(TenantPermissions::class)->authorize('inspections.verify');
        app(\App\Services\Saas\CommercialGate::class)->authorize($mode === 'risk' ? 'findings.risk' : 'findings.corrective', 'write');
        Validator::make(['rows'=>$rows,'mode'=>$mode,'confirmed'=>$input['confirmed']??false], [
            'rows'=>'required|array|min:1|max:100','rows.*.id'=>'required|string|ulid|distinct:ignore_case',
            'rows.*.risk'=>'required|integer|min:0','rows.*.plan'=>'required|integer|min:0',
            'mode'=>'required|in:risk,plan','confirmed'=>'accepted'])->validate();
        usort($rows,fn($a,$b)=>strcmp($a['id'],$b['id']));
        return DB::transaction(function() use ($rows,$mode,$input) {
            app(TenantPermissions::class)->authorize('inspections.verify');
            app(\App\Services\Saas\CommercialGate::class)->authorize($mode === 'risk' ? 'findings.risk' : 'findings.corrective', 'write');
            // Lock in deterministic order before invoking existing individual services.
            foreach ($rows as $row) {
                $f=CorrectiveFinding::query()->whereKey($row['id'])->lockForUpdate()->firstOrFail();
                abort_unless($f->status==='open',409,'Finding is no longer open.');
            }
            foreach ($rows as $row) {
                if ($mode==='risk') {
                    app(FindingRiskAssessment::class)->classify($row['id'],$input['likelihood']??null,$input['impact']??null,$input['notes']??null,(int)$row['risk']);
                } else {
                    app(FindingActionPlanning::class)->save($row['id'],$input,(int)$row['plan'],(int)$row['risk']);
                }
            }
            return count($rows);
        },3);
    }
}
