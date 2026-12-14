<?php

namespace App\Services;

use App\Services\Saas\SubscriptionPolicy;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;

/** Public, read-only projection. No tenant activation, membership, Eloquent scope bypass or raw serialization. */
final class PublicAssetQr
{
    public const PAGE_SIZE = 25;
    public const MAX_PAGE = 1000;

    public function lookup(string $id, string $proof, int $page = 1): ?array
    {
        if (config('inspectra-public-qr.enabled') !== true
            || !preg_match('/\A'.AssetQrPayload::ID_PATTERN.'\z/', $id)
            || !preg_match('/\A[a-f0-9]{64}\z/', $proof)) return null;
        $page = max(1,min(self::MAX_PAGE,$page));

        return DB::transaction(function () use ($id,$proof,$page) {
            $row = DB::table('asset_qr_identities as q')
                ->join('assets as a', function ($join) { $join->on('a.id','=','q.asset_id')->on('a.tenant_id','=','q.tenant_id'); })
                ->join('tenants as t','t.id','=','q.tenant_id')
                ->join('asset_types as ty', function ($join) { $join->on('ty.id','=','a.asset_type_id')->on('ty.tenant_id','=','a.tenant_id'); })
                ->where('q.id',$id)->where('q.public_enabled',true)->whereNull('q.revoked_at')
                ->where('a.is_active',true)->where('t.status','active')
                ->first(['q.id as qr_id','q.token','q.tenant_id','q.public_results_enabled','a.id as asset_id','a.code','a.name','ty.name as type','t.name as company','t.timezone']);
            if (!$row || !hash_equals((string)$row->qr_id,$id)
                || !hash_equals(AssetQrPayload::proof((string)$row->qr_id,$row->token),$proof)) return null;
            $access = app(SubscriptionPolicy::class)->forPublicAssetQr((string)$row->tenant_id);
            if (!$access['view']) return null;

            $history=[];$more=false;$limited=false;$from=null;$through=null;
            $resultsEnabled=$access['history'] && (bool)$row->public_results_enabled;
            if ($access['history']) {
                $tz = in_array($row->timezone, timezone_identifiers_list(), true) ? $row->timezone : 'UTC';
                // Only final approved submissions (never drafts, pending reviews, returned revisions).
                $query = DB::table('inspection_tasks as it')
                    ->join('inspection_executions as e', function ($j) { $j->on('e.task_id','=','it.id')->on('e.tenant_id','=','it.tenant_id'); })
                    ->join('inspection_submissions as s', function ($j) { $j->on('s.execution_id','=','e.id')->on('s.tenant_id','=','e.tenant_id'); })
                    ->join('inspection_reviews as r', function ($j) { $j->on('r.submission_id','=','s.id')->on('r.tenant_id','=','s.tenant_id'); })
                    ->where('it.tenant_id',$row->tenant_id)->where('it.asset_id',$row->asset_id)
                    ->where('it.status','completed')->where('e.status','completed')->where('r.decision','approve')
                    ->whereColumn('s.inspector_id','e.inspector_id')->whereColumn('r.reviewer_id','<>','s.inspector_id')
                    ->whereColumn('r.reviewed_at','>=','s.submitted_at')
                    ->whereNotExists(function ($q) {
                        $q->selectRaw('1')->from('inspection_submissions as newer')
                            ->whereColumn('newer.tenant_id','s.tenant_id')->whereColumn('newer.execution_id','s.execution_id')
                            ->whereColumn('newer.revision','>','s.revision');
                    })
                    ->orderByDesc('s.submitted_at')->orderByDesc('s.id');
                if ($resultsEnabled) {
                    $end=now('UTC');$local=$end->copy()->setTimezone($tz);
                    // Calendar-year period by the tenant's local dates, no future records.
                    $start=$local->copy()->subYearNoOverflow()->startOfDay();
                    $from=$start->toDateString();$through=$local->toDateString();
                    $rows=$query->where('s.submitted_at','>=',$start->copy()->utc()->format('Y-m-d H:i:s'))
                        ->where('s.submitted_at','<=',$end->format('Y-m-d H:i:s'))
                        ->where('r.reviewed_at','<=',$end->format('Y-m-d H:i:s'))
                        ->offset(($page-1)*self::PAGE_SIZE)->limit(self::PAGE_SIZE+1)
                        ->get(['s.submitted_at','r.reviewed_at','s.summary']);
                    $more=$rows->count()>self::PAGE_SIZE && $page<self::MAX_PAGE;
                    $limited=$rows->count()>self::PAGE_SIZE && $page===self::MAX_PAGE;
                    $rows=$rows->take(self::PAGE_SIZE);
                } else {
                    // Legacy public consent was dates of scheduled inspections only.
                    $page=1;$rows=$query->whereNotNull('it.schedule_id')->limit(20)->get(['s.submitted_at','r.reviewed_at']);
                }
                foreach ($rows as $entry) {
                    $item = [
                        'date'=>Carbon::parse($entry->submitted_at,'UTC')->setTimezone($tz)->format('Y-m-d'),
                        'reviewed'=>Carbon::parse($entry->reviewed_at,'UTC')->setTimezone($tz)->format('Y-m-d'),
                    ];
                    // Do not pass raw summary, answer manifest, findings, user IDs, notes or evidence to Blade.
                    if ($resultsEnabled) $item += self::result($entry->summary);
                    $history[]=$item;
                }
            }
            return [
                'company'=>$row->company,'code'=>$row->code,'name'=>$row->name,'type'=>$row->type,
                'historyAvailable'=>$access['history'],'history'=>$history,'resultsEnabled'=>$resultsEnabled,
                'from'=>$from,'through'=>$through,'page'=>$page,'more'=>$more,'limited'=>$limited,
            ];
        });
    }

    /** Only use immutable scorable counts; approval is NOT an equipment fitness certificate. */
    public static function result(mixed $summary): array
    {
        $s=is_string($summary)?json_decode($summary,true,32):null;
        $fields=['pass','fail','na','missing','total'];
        if (!is_array($s)) return ['result'=>'unavailable','pass'=>null,'fail'=>null,'na'=>null];
        foreach ($fields as $key) if (!isset($s[$key]) || !is_int($s[$key]) || $s[$key]<0 || $s[$key]>100000)
            return ['result'=>'unavailable','pass'=>null,'fail'=>null,'na'=>null];
        if ($s['missing']!==0 || $s['pass']+$s['fail']+$s['na']>$s['total'])
            return ['result'=>'unavailable','pass'=>null,'fail'=>null,'na'=>null];
        return ['result'=>$s['fail']>0?'attention':($s['pass']>0?'no_failed':'not_scored'),
            'pass'=>$s['pass'],'fail'=>$s['fail'],'na'=>$s['na']];
    }
}
