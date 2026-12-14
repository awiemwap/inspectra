<?php
namespace App\Services;

use App\Services\Field\FieldSettings;
use App\Services\Saas\{CommercialGate,SubscriptionPolicy};
use App\Tenancy\{TenantContext,TenantPermissions};
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

final class OperationsMonitor
{
    public function canView(): bool {
        return app(TenantPermissions::class)->roleAllows('tenant.settings')
            && app(CommercialGate::class)->allows('dashboard.basic','read');
    }
    public function authorize(): string {
        abort_unless($this->canView(),403);
        return app(TenantContext::class)->id();
    }
    public function patrolAllowed(): bool {
        return $this->canView() && app(FieldSettings::class)->patrolAccess(app(SubscriptionPolicy::class)->forCurrentTenant(),'read');
    }
    public function inspectionsAllowed(): bool {
        return $this->canView() && app(CommercialGate::class)->allows('inspections.execute','read')
            && app(CommercialGate::class)->allows('assets.core','read') && app(TenantPermissions::class)->allows('reports.view');
    }
    public static function window(string $tenant,int $days): array {
        abort_unless(in_array($days,[1,7,30,90,365],true),422);
        $tz=DB::table('tenants')->where('id',$tenant)->value('timezone');
        $tz=is_string($tz)&&in_array($tz,timezone_identifiers_list(),true)?$tz:'UTC';
        $end=now('UTC')->toImmutable();
        $start=$end->setTimezone($tz)->subDays($days-1)->startOfDay()->utc();
        return [$start->format('Y-m-d H:i:s'),$end->format('Y-m-d H:i:s'),$tz];
    }
    /** All latest submissions, including pending and returned, so operational monitor can distinguish review state. */
    public static function latest(string $tenant,string $from,string $to): Builder {
        return DB::table('inspection_submissions as s')
            ->join('inspection_executions as e',fn($j)=>$j->on('e.tenant_id','=','s.tenant_id')->on('e.id','=','s.execution_id'))
            ->join('inspection_tasks as t',fn($j)=>$j->on('t.tenant_id','=','e.tenant_id')->on('t.id','=','e.task_id'))
            ->join('assets as a',fn($j)=>$j->on('a.tenant_id','=','t.tenant_id')->on('a.id','=','t.asset_id'))
            ->join('asset_types as ty',fn($j)=>$j->on('ty.tenant_id','=','a.tenant_id')->on('ty.id','=','a.asset_type_id'))
            ->leftJoin('inspection_reviews as r',fn($j)=>$j->on('r.tenant_id','=','s.tenant_id')->on('r.submission_id','=','s.id'))
            ->leftJoin('users as u','u.id','=','s.inspector_id')
            ->where('s.tenant_id',$tenant)->whereBetween('s.submitted_at',[$from,$to])
            ->whereColumn('s.inspector_id','e.inspector_id')
            ->whereNotExists(fn($q)=>$q->selectRaw('1')->from('inspection_submissions as n')->whereColumn('n.tenant_id','s.tenant_id')->whereColumn('n.execution_id','s.execution_id')->whereColumn('n.revision','>','s.revision'));
    }
    public static function approved(Builder $q,string $to): Builder {
        return $q->where('t.status','completed')->where('e.status','completed')->where('r.decision','approve')
            ->whereColumn('r.reviewer_id','<>','s.inspector_id')->whereColumn('r.reviewed_at','>=','s.submitted_at')->where('r.reviewed_at','<=',$to);
    }
    public static function effectiveStatus(object $p,string $now): string {
        return $p->status==='active' && $p->deadline_at<$now?'expired':$p->status;
    }
    public function snapshot(int $days,?string $selected=null,string $category='',bool $photos=false): array {
        $tenant=$this->authorize();[$from,$to,$tz]=self::window($tenant,$days);
        $patrolAllowed=$this->patrolAllowed();$inspectionAllowed=$this->inspectionsAllowed();
        $pStats=['active'=>0,'completed'=>0,'expired'=>0,'cancelled'=>0,'checkpoints'=>0];
        $iStats=['in_progress'=>0,'latest'=>0,'approved'=>0,'awaiting'=>0,'returned'=>0,'attention'=>0];
        $patrols=collect();$checks=collect();$inspections=collect();$ongoing=collect();$categories=[];$selectedRun=null;
        if($patrolAllowed){
            // Start-date statistics, current effective status; no mutation of expired rows.
            $p=DB::table('safety_patrols as p')->where('p.tenant_id',$tenant)->whereBetween('p.started_at',[$from,$to]);
            foreach((clone $p)->selectRaw("CASE WHEN p.status = 'active' AND p.deadline_at < ? THEN 'expired' ELSE p.status END AS effective, COUNT(*) AS total",[$to])->groupBy("effective")->get() as $r)
                if(array_key_exists($r->effective,$pStats))$pStats[$r->effective]=(int)$r->total;
            $pStats['checkpoints']=DB::table('safety_patrol_checks')->where('tenant_id',$tenant)->whereBetween('received_at',[$from,$to])->count();
            $patrols=(clone $p)->join('users as u','u.id','=','p.user_id')->orderByDesc('p.started_at')->orderByDesc('p.id')->limit(50)
                ->get(['p.id','p.status','p.started_at','p.deadline_at','p.finished_at','p.position','p.snapshot','u.name'])
                ->map(function($r)use($to){$r->status=self::effectiveStatus($r,$to);$s=json_decode($r->snapshot,true,32,JSON_THROW_ON_ERROR);$r->expected=count($s['checkpoints']);unset($r->snapshot);return $r;});
            if($selected!==null){
                $selectedRun=(clone $p)->where('p.id',$selected)->first(['p.id','p.status','p.started_at','p.deadline_at']);
                if($selectedRun)$checks=DB::table('safety_patrol_checks as c')
                    ->join('assets as a',fn($j)=>$j->on('a.tenant_id','=','c.tenant_id')->on('a.id','=','c.asset_id'))
                    ->where('c.tenant_id',$tenant)->where('c.patrol_id',$selected)->orderBy('c.position')
                    ->get(['c.position','c.received_at','c.accuracy_meters','c.distance_meters','c.latitude','c.longitude','c.photo_bytes','c.photo_deleted_at','a.name','a.code',...($photos?['c.photo_data']:[])]);
            }
        }
        if($inspectionAllowed){
            $categories=DB::table('asset_categories')->where('tenant_id',$tenant)->orderBy('name')->pluck('name','id')->all();
            abort_unless($category===''||array_key_exists($category,$categories),404);
            $active=DB::table('inspection_executions as e')
                ->join('inspection_tasks as t',fn($j)=>$j->on('t.tenant_id','=','e.tenant_id')->on('t.id','=','e.task_id'))
                ->join('assets as a',fn($j)=>$j->on('a.tenant_id','=','t.tenant_id')->on('a.id','=','t.asset_id'))
                ->join('asset_types as ty',fn($j)=>$j->on('ty.tenant_id','=','a.tenant_id')->on('ty.id','=','a.asset_type_id'))
                ->leftJoin('users as u','u.id','=','e.inspector_id')
                ->where('e.tenant_id',$tenant)->where('e.status','in_progress')->where('t.status','in_progress')
                ->whereBetween('e.started_at',[$from,$to])->when($category!=='',fn($j)=>$j->where('ty.asset_category_id',$category));
            $iStats['in_progress']=(clone $active)->count();
            $ongoing=$active->orderByDesc('e.started_at')->orderByDesc('e.id')->limit(25)->get(['a.code','a.name','ty.name as type','u.name as inspector','e.started_at']);
            $q=self::latest($tenant,$from,$to)->when($category!=='',fn($j)=>$j->where('ty.asset_category_id',$category));
            $iStats['latest']=(clone $q)->count();
            $iStats['approved']=self::approved(clone $q,$to)->count();
            $iStats['awaiting']=(clone $q)->whereNull('r.id')->where('t.status','submitted')->count();
            $iStats['returned']=(clone $q)->where('r.decision','return')->count();
            // Exact attention count, stream only the summary column; no raw evidence.
            foreach(self::approved(clone $q,$to)->select('s.summary')->cursor() as $r)
                if(PublicAssetQr::result($r->summary)['result']==='attention')$iStats['attention']++;
            $inspections=$q->orderByDesc('s.submitted_at')->orderByDesc('s.id')->limit(50)
                ->get(['t.id as task_id','a.code','a.name','ty.name as type','u.name as inspector','s.submitted_at','s.revision','s.summary','t.status','r.decision'])
                ->map(function($r){$r->outcome=PublicAssetQr::result($r->summary);unset($r->summary);return $r;});
        }
        return compact('patrolAllowed','inspectionAllowed','pStats','iStats','patrols','checks','inspections','ongoing','categories','selectedRun','from','to','tz');
    }
    public function selectPatrol(string $id,int $days): void {
        $tenant=$this->authorize();abort_unless($this->patrolAllowed(),403);[$from,$to]=self::window($tenant,$days);
        abort_unless(DB::table('safety_patrols')->where('tenant_id',$tenant)->where('id',$id)->whereBetween('started_at',[$from,$to])->exists(),404);
    }
}
