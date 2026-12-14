<?php

namespace App\Services;

use App\Models\Asset;
use App\Services\Api\ApiContext;
use App\Services\Saas\SubscriptionPolicy;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/** Authenticated tenant-scoped projection; never expose review notes, answers or evidence. */
final class MobileAssetProfile
{
    private const EXPIRY_KEYS = ['expiry_date','expiration_date','expired_date','expired_at','expiry','expiration','expired','expiry_at','expired_on',
        'tanggal_expired','tanggal_kedaluwarsa','tanggal_kadaluarsa','tanggal_kadaluwarsa',
        'kedaluwarsa','kadaluarsa','kadaluwarsa','tgl_kedaluwarsa','tgl_kadaluarsa','tgl_kadaluwarsa','masa_berlaku'];

    public function get(Asset $asset, int $page): array
    {
        $tenant = DB::table('tenants')->where('id',$asset->tenant_id)->first(['name','timezone']);
        abort_unless($tenant,404);
        $tz = in_array($tenant->timezone,timezone_identifiers_list(),true) ? $tenant->timezone : 'UTC';
        $end=now('UTC'); $local=$end->copy()->setTimezone($tz);
        $start=$local->copy()->subYearNoOverflow()->startOfDay();
        $asset->load(['type.category','area.floor.building.site']);
        $attributes=[]; $expiryDates=[];
        $values=$asset->attributes_data ?? [];
        foreach ($asset->type?->attribute_schema ?? [] as $field) {
            if (!is_array($field) || !is_string($field['key']??null) || !is_string($field['label']??null)) continue;
            $key=$field['key']; $value=$values[$key]??null;
            if (!is_scalar($value) || $value==='') continue;
            $attributes[]=['label'=>$field['label'],'value'=>$value,'unit'=>$field['unit']??null];
            if (($field['type']??null)==='date' && in_array($key,self::EXPIRY_KEYS,true)
                && is_string($value) && preg_match('/\A(\d{4})-(\d{2})-(\d{2})\z/',$value,$parts)
                && checkdate((int)$parts[2],(int)$parts[3],(int)$parts[1])) $expiryDates[]=$value;
        }
        $expiryDates=array_values(array_unique($expiryDates));
        $expiry=count($expiryDates)===1 ? $expiryDates[0] : null;
        $expiryStatus=count($expiryDates)>1?'conflict':($expiry===null?'unknown':
            ($expiry<$local->toDateString()?'expired':($expiry<=$local->copy()->addDays(30)->toDateString()?'due_soon':'valid_date')));

        $available=app(SubscriptionPolicy::class)->allows(app(ApiContext::class)->policy(),'inspections.execute','read');
        $history=[]; $more=false; $limited=false;
        if ($available) {
            // Same final-approved and tenant-local year semantics as PublicAssetQr, without public opt-in.
            $rows=DB::table('inspection_tasks as it')
                ->join('inspection_executions as e',function($j){$j->on('e.task_id','=','it.id')->on('e.tenant_id','=','it.tenant_id');})
                ->join('inspection_submissions as s',function($j){$j->on('s.execution_id','=','e.id')->on('s.tenant_id','=','e.tenant_id');})
                ->join('inspection_reviews as r',function($j){$j->on('r.submission_id','=','s.id')->on('r.tenant_id','=','s.tenant_id');})
                ->where('it.tenant_id',$asset->tenant_id)->where('it.asset_id',$asset->id)
                ->where('it.status','completed')->where('e.status','completed')->where('r.decision','approve')
                ->whereColumn('s.inspector_id','e.inspector_id')->whereColumn('r.reviewer_id','<>','s.inspector_id')
                ->whereColumn('r.reviewed_at','>=','s.submitted_at')
                ->whereNotExists(function($q){
                    $q->selectRaw('1')->from('inspection_submissions as newer')
                        ->whereColumn('newer.tenant_id','s.tenant_id')->whereColumn('newer.execution_id','s.execution_id')
                        ->whereColumn('newer.revision','>','s.revision');
                })
                ->where('s.submitted_at','>=',$start->copy()->utc()->format('Y-m-d H:i:s'))
                ->where('s.submitted_at','<=',$end->format('Y-m-d H:i:s'))
                ->where('r.reviewed_at','<=',$end->format('Y-m-d H:i:s'))
                ->orderByDesc('s.submitted_at')->orderByDesc('s.id')
                ->offset(($page-1)*PublicAssetQr::PAGE_SIZE)->limit(PublicAssetQr::PAGE_SIZE+1)
                ->get(['s.submitted_at','r.reviewed_at','s.summary']);
            $more=$rows->count()>PublicAssetQr::PAGE_SIZE && $page<PublicAssetQr::MAX_PAGE;
            $limited=$rows->count()>PublicAssetQr::PAGE_SIZE && $page===PublicAssetQr::MAX_PAGE;
            foreach ($rows->take(PublicAssetQr::PAGE_SIZE) as $row) {
                $history[]=['date'=>Carbon::parse($row->submitted_at,'UTC')->setTimezone($tz)->toDateString(),
                    'reviewed'=>Carbon::parse($row->reviewed_at,'UTC')->setTimezone($tz)->toDateString()]
                    + PublicAssetQr::result($row->summary);
            }
        }
        return [
            'id'=>$asset->id,'code'=>$asset->code,'name'=>$asset->name,'serial_number'=>$asset->serial_number,
            'company'=>$tenant->name,'type'=>$asset->type?->name,'category'=>$asset->type?->category?->name,
            'site'=>$asset->area?->floor?->building?->site?->name,'building'=>$asset->area?->floor?->building?->name,
            'floor'=>$asset->area?->floor?->name,'area'=>$asset->area?->name,'attributes'=>$attributes,
            'expiry_date'=>$expiry,'expiry_status'=>$expiryStatus,'history_available'=>$available,
            'from'=>$start->toDateString(),'through'=>$local->toDateString(),'history'=>$history,
            'page'=>$page,'has_more'=>$more,'limited'=>$limited,
        ];
    }
}
