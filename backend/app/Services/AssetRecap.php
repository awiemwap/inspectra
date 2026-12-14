<?php
namespace App\Services;

use App\Models\{Asset,AssetCategory};
use App\Services\Saas\CommercialGate;
use App\Tenancy\{TenantContext,TenantPermissions};
use Illuminate\Validation\ValidationException;
use Illuminate\Database\Eloquent\Builder;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class AssetRecap
{
    const MAX_ASSETS=10000;
    const MAX_INSPECTIONS=25000;
    public function canView(): bool {
        return app(TenantPermissions::class)->roleAllows('tenant.settings')
            && app(TenantPermissions::class)->allows('assets.view') && app(CommercialGate::class)->allows('assets.core','read');
    }
    public function authorize(bool $inspection=false,bool $export=false): string {
        abort_unless($this->canView(),403);
        $gate=app(CommercialGate::class);
        if($inspection){app(TenantPermissions::class)->authorize('reports.view');$gate->authorize('inspections.execute','read');}
        if($export){app(TenantPermissions::class)->authorize('reports.view');$gate->authorize('reports.csv','export');$gate->authorize('assets.core','export');if($inspection)$gate->authorize('inspections.execute','export');}
        return app(TenantContext::class)->id();
    }
    public function categories(): array {
        $this->authorize();return AssetCategory::query()->orderBy('name')->pluck('name','id')->all();
    }
    public function assets(string $category): Builder {
        $this->authorize();
        if($category!=='')abort_unless(AssetCategory::query()->whereKey($category)->exists(),404);
        return Asset::query()->when($category!=='',fn($q)=>$q->whereHas('type',fn($x)=>$x->where('asset_category_id',$category)));
    }
    private function assetList(string $category,int $limit): \Illuminate\Database\Eloquent\Collection {
        return $this->assets($category)->with(['type.category','area.floor.building.site'])
            ->orderBy('code')->orderBy('id')->limit($limit)->get();
    }
    private function basic(Asset $a): array {
        return [$a->code,$a->name,$a->type?->category?->name,$a->type?->name,$a->serial_number,
            $a->area?->floor?->building?->site?->name,$a->area?->floor?->building?->name,$a->area?->floor?->name,$a->area?->name,$a->is_active?'1':'0'];
    }
    private function headings(): array {
        return ['asset_code','asset_name','category','asset_type','serial_number','site','building','floor','area','active'];
    }
    private function tooMany(): never {throw ValidationException::withMessages(['category'=>__('operations.limit')]);}
    public function preview(string $category,int $days): array {
        $tenant=$this->authorize();$inspection=app(CommercialGate::class)->allows('inspections.execute','read')&&app(TenantPermissions::class)->allows('reports.view');
        [$from,$to,$tz]=OperationsMonitor::window($tenant,$days);
        $total=$this->assets($category)->count();$assets=$this->assetList($category,100);
        $stats=$inspection?$this->summaries($assets->modelKeys(),$tenant,$from,$to):[];
        $rows=$assets->map(fn($a)=>['code'=>$a->code,'name'=>$a->name,'category'=>$a->type?->category?->name,'type'=>$a->type?->name,'active'=>$a->is_active,'stats'=>$stats[$a->id]??self::blank()])->all();
        return compact('rows','total','inspection','from','to','tz');
    }
    private static function blank(): array {return ['approved'=>0,'attention'=>0,'no_failed'=>0,'not_scored'=>0,'unavailable'=>0,'latest_at'=>'','latest_result'=>''];}
    /** Group exact final approved records over the selected period. No per-asset N+1 queries. */
    private function summaries(array $ids,string $tenant,string $from,string $to): array {
        $stats=[];$count=0;
        foreach(array_chunk($ids,500) as $chunk){
            $q=OperationsMonitor::approved(OperationsMonitor::latest($tenant,$from,$to),$to)->whereIn('a.id',$chunk)
                ->orderByDesc('s.submitted_at')->orderByDesc('s.id')->limit(self::MAX_INSPECTIONS+1);
            foreach($q->select('a.id as asset_id','s.submitted_at','s.summary')->cursor() as $r){
                if(++$count>self::MAX_INSPECTIONS)$this->tooMany();
                $id=$r->asset_id;$result=PublicAssetQr::result($r->summary)['result'];
                if(!isset($stats[$id])){$stats[$id]=self::blank();$stats[$id]['latest_at']=$r->submitted_at;$stats[$id]['latest_result']=$result;}
                $stats[$id]['approved']++;$stats[$id][$result]++;
            }
        }
        return $stats;
    }
    public function export(string $category,int $days,string $mode): StreamedResponse {
        abort_unless(in_array($mode,['assets','recap','history'],true),422);
        $tenant=$this->authorize($mode!=='assets',true);[$from,$to]=OperationsMonitor::window($tenant,$days);
        $assets=$this->assetList($category,self::MAX_ASSETS+1);
        if($assets->count()>self::MAX_ASSETS)$this->tooMany();
        $head=$this->headings();$rows=[];
        if($mode==='assets'){
            foreach($assets as $a)$rows[]=$this->basic($a);
        }elseif($mode==='recap'){
            $head=array_merge($head,['approved','attention','no_failed','not_scored','unavailable','latest_submitted_utc','latest_result','period_from_utc','period_through_utc']);
            $stats=$this->summaries($assets->modelKeys(),$tenant,$from,$to);
            foreach($assets as $a)$rows[]=array_merge($this->basic($a),array_values($stats[$a->id]??self::blank()),[$from,$to]);
        }else{
            $head=array_merge($head,['submitted_utc','reviewed_utc','result','pass','fail','na']);
            $byId=$assets->keyBy('id');
            foreach(array_chunk($assets->modelKeys(),500) as $ids){
                $q=OperationsMonitor::approved(OperationsMonitor::latest($tenant,$from,$to),$to)->whereIn('a.id',$ids)
                    ->orderBy('a.code')->orderByDesc('s.submitted_at')->orderByDesc('s.id')->limit(self::MAX_INSPECTIONS+1);
                foreach($q->select('a.id as asset_id','s.submitted_at','r.reviewed_at','s.summary')->cursor() as $r){
                    if(count($rows)>=self::MAX_INSPECTIONS)$this->tooMany();
                    $v=PublicAssetQr::result($r->summary);
                    $rows[]=array_merge($this->basic($byId[$r->asset_id]),[$r->submitted_at,$r->reviewed_at,$v['result'],$v['pass'],$v['fail'],$v['na']]);
                }
            }
        }
        return self::csv('inspectra-'.$mode.'.csv',$head,$rows);
    }
    /** Neutralize spreadsheet formulas even when a dangerous prefix is preceded by whitespace/control characters. */
    public static function cell(mixed $value): string {
        $s=(string)($value??'');
        return preg_match('/\A(?:[\x00-\x20\x{FEFF}\p{Z}]*[=+\-@]|[\x00-\x1f])/u',$s)===1?"'".$s:$s;
    }
    public static function csv(string $filename,array $heading,array $rows): StreamedResponse {
        return response()->streamDownload(function()use($heading,$rows){
            $f=fopen('php://output','wb');fwrite($f,"\xEF\xBB\xBF");
            fputcsv($f,$heading,',','"','');
            foreach($rows as $row)fputcsv($f,array_map([self::class,'cell'],$row),',','"','');
            fclose($f);
        },$filename,['Content-Type'=>'text/csv; charset=UTF-8','Cache-Control'=>'no-store, private']);
    }
}
