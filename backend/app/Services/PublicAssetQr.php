<?php

namespace App\Services;

use App\Services\Saas\SubscriptionPolicy;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;

/** Public, read-only projection. No tenant activation, membership, Eloquent scope bypass or raw serialization. */
final class PublicAssetQr
{
    public function lookup(string $id, string $proof): ?array
    {
        if (config('inspectra-public-qr.enabled') !== true
            || !preg_match('/\A'.AssetQrPayload::ID_PATTERN.'\z/', $id)
            || !preg_match('/\A[a-f0-9]{64}\z/', $proof)) return null;

        return DB::transaction(function () use ($id,$proof) {
            $row = DB::table('asset_qr_identities as q')
                ->join('assets as a', function ($join) { $join->on('a.id','=','q.asset_id')->on('a.tenant_id','=','q.tenant_id'); })
                ->join('tenants as t','t.id','=','q.tenant_id')
                ->join('asset_types as ty', function ($join) { $join->on('ty.id','=','a.asset_type_id')->on('ty.tenant_id','=','a.tenant_id'); })
                ->where('q.id',$id)->where('q.public_enabled',true)->whereNull('q.revoked_at')
                ->where('a.is_active',true)->where('t.status','active')
                ->first(['q.id as qr_id','q.token','q.tenant_id','a.id as asset_id','a.code','a.name','ty.name as type','t.name as company','t.timezone']);
            if (!$row || !hash_equals((string)$row->qr_id,$id)
                || !hash_equals(AssetQrPayload::proof((string)$row->qr_id,$row->token),$proof)) return null;
            $access = app(SubscriptionPolicy::class)->forPublicAssetQr((string)$row->tenant_id);
            if (!$access['view']) return null;

            $history = [];
            if ($access['history']) {
                // Approved and completed scheduled inspections only. Never select answers, findings,
                // evidence, inspectors, review notes, due dates, or full internal record IDs.
                $rows = DB::table('inspection_tasks as it')
                    ->join('inspection_executions as e', function ($j) { $j->on('e.task_id','=','it.id')->on('e.tenant_id','=','it.tenant_id'); })
                    ->join('inspection_submissions as s', function ($j) { $j->on('s.execution_id','=','e.id')->on('s.tenant_id','=','e.tenant_id'); })
                    ->join('inspection_reviews as r', function ($j) { $j->on('r.submission_id','=','s.id')->on('r.tenant_id','=','s.tenant_id'); })
                    ->where('it.tenant_id',$row->tenant_id)->where('it.asset_id',$row->asset_id)
                    ->whereNotNull('it.schedule_id')->where('it.status','completed')->where('e.status','completed')
                    ->where('r.decision','approve')
                    ->orderByDesc('s.submitted_at')->orderByDesc('s.id')->limit(20)
                    ->get(['s.submitted_at','r.reviewed_at']);
                $tz = in_array($row->timezone, timezone_identifiers_list(), true) ? $row->timezone : 'UTC';
                foreach ($rows as $entry) {
                    $history[] = [
                        'date'=>Carbon::parse($entry->submitted_at,'UTC')->setTimezone($tz)->format('Y-m-d'),
                        'reviewed'=>Carbon::parse($entry->reviewed_at,'UTC')->setTimezone($tz)->format('Y-m-d'),
                    ];
                }
            }
            return [
                'company'=>$row->company,'code'=>$row->code,'name'=>$row->name,'type'=>$row->type,
                'historyAvailable'=>$access['history'],'history'=>$history,
            ];
        });
    }
}
