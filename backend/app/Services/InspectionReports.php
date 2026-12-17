<?php

namespace App\Services;

use App\Models\{Asset,AssetCategory};
use App\Services\Saas\CommercialGate;
use App\Support\Ui\InspectionExecutionLabels;
use App\Tenancy\{TenantContext,TenantPermissions};
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Operational report of inspection evidence, NOT a fitness certification. */
final class InspectionReports
{
    public const PAGE_SIZE=40;
    public const MAX_EXPORT_ROWS=2500;
    public const MAX_HISTORY_RECORDS=2000;
    public const QUESTIONS_PER_BAND=5;

    public function canView(): bool {
        $p=app(TenantPermissions::class);$g=app(CommercialGate::class);
        return $p->roleAllows('inspections.verify') && $p->allows('reports.view') && $p->allows('assets.view')
            && $p->allows('templates.view') && $g->allows('inspections.execute','read');
    }
    public function canExport(string $format): bool {
        if (!$this->canView() || !in_array($format,['print','xlsx','pdf'],true)) return false;
        $g=app(CommercialGate::class);
        return $g->allows('reports.'.($format==='print'?'pdf':$format),'export')
            && $g->allows('assets.core','export') && $g->allows('inspections.execute','export');
    }
    public function identity(?string $format=null): string {
        abort_unless($this->canView()&&($format===null||$this->canExport($format)),403);
        return auth()->id().':'.app(TenantContext::class)->id();
    }
    private function tenant(): string { $this->identity();return app(TenantContext::class)->id(); }
    private function organization(): object {
        return DB::table('tenants')->where('id',$this->tenant())->first(['name','timezone']);
    }
    private function timezone(object $tenant): string {
        return in_array($tenant->timezone,timezone_identifiers_list(),true)?$tenant->timezone:'UTC';
    }
    public function currentYear(): int {
        return (int)now('UTC')->setTimezone($this->timezone($this->organization()))->format('Y');
    }
    public function categories(): array {
        $this->identity();return AssetCategory::query()->orderBy('name')->pluck('name','id')->all();
    }
    private function category(string $category): string {
        if ($category==='') return __('operations.all_categories');
        abort_unless(strlen($category)===26,404);
        return AssetCategory::query()->findOrFail($category)->name;
    }
    private function utcNow(): string {return now('UTC')->format('Y-m-d H:i:s');}
    private function approved(string $tenant,string $from,string $to,string $category): Builder {
        return OperationsMonitor::approved(OperationsMonitor::latest($tenant,$from,$to),$to)
            ->when($category!=='',fn($q)=>$q->where('ty.asset_category_id',$category));
    }
    private static function location(object $row): string {
        return implode(' / ',array_filter([$row->site,$row->building,$row->floor,$row->area],fn($v)=>is_string($v)&&$v!==''));
    }
    private function inventory(string $tenant,string $category,bool $active): Builder {
        return DB::table('assets as aa')
            ->join('asset_types as aty',fn($j)=>$j->on('aty.tenant_id','=','aa.tenant_id')->on('aty.id','=','aa.asset_type_id'))
            ->join('asset_categories as ac',fn($j)=>$j->on('ac.tenant_id','=','aty.tenant_id')->on('ac.id','=','aty.asset_category_id'))
            ->join('areas as ar',fn($j)=>$j->on('ar.tenant_id','=','aa.tenant_id')->on('ar.id','=','aa.area_id'))
            ->join('floors as fl',fn($j)=>$j->on('fl.tenant_id','=','ar.tenant_id')->on('fl.id','=','ar.floor_id'))
            ->join('buildings as bu',fn($j)=>$j->on('bu.tenant_id','=','fl.tenant_id')->on('bu.id','=','fl.building_id'))
            ->join('sites as si',fn($j)=>$j->on('si.tenant_id','=','bu.tenant_id')->on('si.id','=','bu.site_id'))
            ->where('aa.tenant_id',$tenant)->when($active,fn($q)=>$q->where('aa.is_active',true))
            ->when($category!=='',fn($q)=>$q->where('aty.asset_category_id',$category))
            ->select('aa.id','aa.code','aa.name','aa.is_active','ac.name as category','aty.name as type','si.name as site','bu.name as building','fl.name as floor','ar.name as area');
    }
    /** Row-number selects exactly ONE latest final-approved inspection per asset, not per failed question. */
    private function fitnessQuery(string $tenant,string $category,string $now): Builder {
        $ranked=$this->approved($tenant,'1000-01-01 00:00:00',$now,$category)
            ->where('a.is_active',true)->select('a.id as asset_id','s.id as submission_id','t.id as task_id','s.submitted_at','r.reviewed_at','s.summary')
            ->selectSub(DB::table('corrective_findings as cf')->selectRaw('count(*)')->whereColumn('cf.tenant_id','s.tenant_id')->whereColumn('cf.submission_id','s.id')->where('cf.status','open'),'open_findings')
            ->selectRaw('ROW_NUMBER() OVER (PARTITION BY a.id ORDER BY s.submitted_at DESC, s.id DESC) AS rn');
        return $this->inventory($tenant,$category,true)
            ->leftJoinSub($ranked,'last_approved',fn($j)=>$j->on('last_approved.asset_id','=','aa.id')->where('last_approved.rn',1))
            ->addSelect('last_approved.submission_id','last_approved.task_id','last_approved.submitted_at','last_approved.reviewed_at','last_approved.summary','last_approved.open_findings')
            ->orderBy('aa.code')->orderBy('aa.id');
    }
    public static function statusLabel(string $status): string {
        return match($status) {
            'attention'=>__('asset-report.attention'),
            'no_failed'=>__('asset-report.no_failed'),
            'not_scored'=>__('asset-report.not_scored'),
            'never'=>__('asset-report.never'),
            default=>__('asset-report.unavailable'),
        };
    }
    private function localDate(?string $utc,string $tz,bool $time=false): string {
        return $utc===null?'—':Carbon::parse($utc,'UTC')->setTimezone($tz)->format($time?'d/m/Y H:i':'d/m/Y');
    }
    private function tooMany(): never {throw ValidationException::withMessages(['category'=>__('asset-report.limit')]);}
    private function outcome(object $row): array {
        return $row->submission_id===null?['result'=>'never','pass'=>null,'fail'=>null,'na'=>null]:PublicAssetQr::result($row->summary);
    }
    /** Exact counts are independent of pagination. Optional rows are only latest-approved anomalies. */
    public function fitness(string $category='',int $page=1,bool $export=false,bool $countOnly=false): array {
        abort_unless($page>=1&&$page<=100000,422);
        $tenant=$this->tenant();$categoryLabel=$this->category($category);$org=$this->organization();$tz=$this->timezone($org);$now=$this->utcNow();
        $stats=['total'=>0,'attention'=>0,'no_failed'=>0,'not_scored'=>0,'unavailable'=>0,'never'=>0];
        $rows=[];$offset=($page-1)*self::PAGE_SIZE;
        foreach($this->fitnessQuery($tenant,$category,$now)->cursor() as $r) {
            $v=$this->outcome($r);$stats['total']++;$stats[$v['result']]++;
            if ($v['result']!=='attention'||$countOnly) continue;
            if (!$export&&($stats['attention']<=$offset||count($rows)>=self::PAGE_SIZE)) continue;
            if ($export&&count($rows)>=self::MAX_EXPORT_ROWS) $this->tooMany();
            $rows[]=['asset_id'=>$r->id,'task_id'=>$r->task_id,'submission_id'=>$r->submission_id,'code'=>$r->code,'name'=>$r->name,
                'type'=>$r->type,'category'=>$r->category,'location'=>self::location($r),'date'=>$this->localDate($r->submitted_at,$tz,true),
                'reviewed'=>$this->localDate($r->reviewed_at,$tz,true),'fail'=>$v['fail'],'open_findings'=>(int)$r->open_findings,'notes'=>''];
        }
        if ($rows) {
            $notes=$this->findingNotes($tenant,array_column($rows,'submission_id'));
            foreach($rows as &$row)$row['notes']=$notes[$row['submission_id']]??'—';
            unset($row);
        }
        $pending=$countOnly?['count'=>0,'rows'=>[]]:$this->pending($tenant,$category,$now,$tz);
        return ['stats'=>$stats,'rows'=>$rows,'pending'=>$pending,'reportPage'=>$page,'more'=>$stats['attention']>$offset+self::PAGE_SIZE,
            'categoryLabel'=>$categoryLabel,'company'=>$org->name,'asOf'=>$this->localDate($now,$tz,true),'tz'=>$tz];
    }
    /** Submitted anomalies are deliberately separate; they are not official history or approved count. */
    private function pending(string $tenant,string $category,string $now,string $tz): array {
        $q=OperationsMonitor::latest($tenant,'1000-01-01 00:00:00',$now)
            ->whereNull('r.id')->where('t.status','submitted')->where('e.status','submitted')->where('a.is_active',true)
            ->when($category!=='',fn($q)=>$q->where('ty.asset_category_id',$category));
        $count=0;$rows=[];
        foreach($q->select('t.id as task_id','a.code','a.name','s.submitted_at','s.summary','s.inspector_id')
            ->orderBy('s.submitted_at')->orderBy('s.id')->cursor() as $r){
            $v=PublicAssetQr::result($r->summary);if ($v['result']!=='attention') continue;
            $count++;
            if(count($rows)<50)$rows[]=['task_id'=>$r->task_id,'code'=>$r->code,'name'=>$r->name,
                'date'=>$this->localDate($r->submitted_at,$tz,true),'fail'=>$v['fail'],'can_review'=>(int)$r->inspector_id!==(int)auth()->id()&&app(TenantPermissions::class)->allows('inspections.verify')];
        }
        return compact('count','rows');
    }
    private function findingNotes(string $tenant,array $ids): array {
        $out=[];
        foreach(array_chunk(array_values(array_unique($ids)),400) as $chunk)
            foreach(DB::table('inspection_findings')->where('tenant_id',$tenant)->whereIn('submission_id',$chunk)->orderBy('id')->get(['submission_id','detail']) as $f) {
                $v=json_decode($f->detail,true);
                if(!is_array($v)||!is_string($v['label']??null))continue;
                $out[$f->submission_id][]=$v['label'].(isset($v['actual'])&&is_scalar($v['actual'])?': '.(string)$v['actual']:'');
            }
        return array_map(fn($v)=>implode('; ',$v),$out);
    }
    public function unfitDocument(string $category): array {
        $d=$this->fitness($category,1,true);
        $headers=[__('asset-report.code'),__('asset-report.asset'),__('asset-report.type'),__('asset-report.location'),__('asset-report.date'),__('asset-report.failed_items'),__('asset-report.open_findings'),__('asset-report.notes')];
        $rows=array_map(fn($r)=>[$r['code'],$r['name'],$r['type'],$r['location'],$r['date'],(string)$r['fail'],(string)$r['open_findings'],$r['notes']],$d['rows']);
        return ['title'=>__('asset-report.unfit_title'),'company'=>$d['company'],'period'=>$d['categoryLabel'].' · '.$d['asOf'].' '.$d['tz'],
            'summary'=>__('asset-report.export_summary',['total'=>$d['stats']['total'],'attention'=>$d['stats']['attention'],'unknown'=>$d['stats']['never']+$d['stats']['unavailable']+$d['stats']['not_scored']]),
            'disclaimer'=>__('asset-report.disclaimer'),'sections'=>[['heading'=>__('asset-report.unfit_title'),'headers'=>$headers,'rows'=>$rows]]];
    }
    private function answer(array $q,mixed $v): string {
        if ($v===null||$v==='') return '—';
        if (is_array($v)) return array_is_list($v)&&count(array_filter($v,'is_scalar'))===count($v)?implode(', ',array_map('strval',$v)):'—';
        if (!is_scalar($v)) return '—';
        if (in_array($q['type'],['pass_fail_na','boolean','severity'],true))return InspectionExecutionLabels::state($v);
        return (string)$v;
    }
    /** Calendar year in tenant timezone. Historical answers come only from immutable submissions and pinned snapshots. */
    public function annualDocument(string $category,string $assetCode,int $year): array {
        $tenant=$this->tenant();$label=$this->category($category);$org=$this->organization();$tz=$this->timezone($org);
        abort_unless($year>=2000&&$year<=$this->currentYear(),422);
        abort_unless(mb_strlen($assetCode)<=150,422);
        $assetId=null;
        if($assetCode!==''){
            $asset=Asset::query()->where('code',$assetCode)->when($category!=='',fn($q)=>$q->whereHas('type',fn($t)=>$t->where('asset_category_id',$category)))->firstOrFail();
            $assetId=$asset->id;
        }
        $start=Carbon::create($year,1,1,0,0,0,$tz)->utc()->format('Y-m-d H:i:s');
        $end=Carbon::create($year,12,31,23,59,59,$tz)->utc()->format('Y-m-d H:i:s');
        $now=$this->utcNow();$end=min($end,$now);
        // Old approved submissions may have been reviewed after the report year; include them if approved by now.
        $query=OperationsMonitor::approved(OperationsMonitor::latest($tenant,$start,$end),$now)
            ->when($category!=='',fn($q)=>$q->where('ty.asset_category_id',$category))->when($assetId!==null,fn($q)=>$q->where('a.id',$assetId))
            ->orderBy('a.code')->orderBy('a.id')->orderBy('s.submitted_at')->orderBy('s.id')
            ->limit(self::MAX_HISTORY_RECORDS+1)->select('a.id as asset_id','s.id as submission_id','s.submitted_at','s.summary','s.answer_manifest','e.template_snapshot','r.notes as review_note');
        $groups=[];$counter=0;$ids=[];
        foreach($query->cursor() as $r){
            if(++$counter>self::MAX_HISTORY_RECORDS)$this->tooMany();
            $snapshot=json_decode($r->template_snapshot,true,64,JSON_THROW_ON_ERROR);$answers=json_decode($r->answer_manifest,true,64,JSON_THROW_ON_ERROR);
            abort_unless(is_array($snapshot['questions']??null)&&is_array($answers),422);
            $questions=array_values(array_filter($snapshot['questions'],fn($q)=>!in_array($q['type'],['photo','signature'],true)));
            // Changing checklist versions or labels creates a separate, accurate table.
            $key=$r->asset_id.':'.hash('sha256',json_encode([$snapshot['version_id']??null,$questions],JSON_THROW_ON_ERROR));
            if(!isset($groups[$key]))$groups[$key]=['asset_id'=>$r->asset_id,'title'=>(string)($snapshot['title']??''),'version'=>(string)($snapshot['version']??''),'questions'=>$questions,'entries'=>[]];
            $cells=[];foreach($questions as $q)$cells[]=$this->answer($q,$answers[$q['id']]??null);
            $groups[$key]['entries'][]=['date'=>$this->localDate($r->submitted_at,$tz),'result'=>self::statusLabel(PublicAssetQr::result($r->summary)['result']),
                'cells'=>$cells,'submission_id'=>$r->submission_id,'review_note'=>$r->review_note];
            $ids[]=$r->submission_id;
        }
        $notes=$this->findingNotes($tenant,$ids);$assets=[];
        $assetIds=array_values(array_unique(array_column($groups,'asset_id')));
        foreach(array_chunk($assetIds,400) as $chunk)
            foreach($this->inventory($tenant,$category,false)->whereIn('aa.id',$chunk)->get() as $row)$assets[$row->id]=$row;
        $sections=[];$rowCount=0;
        foreach($groups as $g){
            $a=$assets[$g['asset_id']]??null;abort_unless($a,409);
            $bands=array_chunk($g['questions'],self::QUESTIONS_PER_BAND);if(!$bands)$bands=[[]];
            $heading=$a->code.' | '.$a->name.' | '.$a->type.' | '.__('asset-report.location').': '.self::location($a).' | '.$g['title'].' v'.$g['version'];
            foreach($bands as $i=>$band){
                $headers=array_merge([__('asset-report.date')],array_column($band,'label'),[__('asset-report.result'),__('asset-report.notes')]);$rows=[];
                foreach($g['entries'] as $entry){
                    if(++$rowCount>self::MAX_EXPORT_ROWS)$this->tooMany();
                    $memo=implode(' · ',array_filter([$notes[$entry['submission_id']]??null,$entry['review_note']],fn($v)=>is_string($v)&&trim($v)!==''));
                    $rows[]=array_merge([$entry['date']],array_slice($entry['cells'],$i*self::QUESTIONS_PER_BAND,count($band)),[$entry['result'],$memo!==''?$memo:'—']);
                }
                $sections[]=['heading'=>$heading.(count($bands)>1?' ('.($i+1).'/'.count($bands).')':''),'headers'=>$headers,'rows'=>$rows];
            }
        }
        return ['title'=>__('asset-report.annual_title').($category!==''?' — '.$label:''),'company'=>$org->name,'period'=>__('asset-report.year_period',['year'=>$year]).' · '.$label.($assetCode!==''?' · '.$assetCode:'').' · '.$tz,
            'summary'=>__('asset-report.history_count',['count'=>$counter]),'disclaimer'=>__('asset-report.history_disclaimer'),'sections'=>$sections];
    }
}
