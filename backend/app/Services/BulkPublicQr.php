<?php
namespace App\Services;

use App\Models\{Asset,AssetQrIdentity};
use App\Services\Saas\{CommercialGate,SubscriptionPolicy};
use App\Tenancy\{TenantContext,TenantPermissions};
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\Database\Eloquent\Collection;
use Symfony\Component\HttpFoundation\StreamedResponse;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

final class BulkPublicQr
{
    const MAX_BATCH=100;
    private function assets(array $ids): Collection {
        abort_unless(app(TenantPermissions::class)->roleAllows('tenant.settings'),403);
        if(count($ids)<1||count($ids)>self::MAX_BATCH)throw ValidationException::withMessages(['assets'=>__('operations.batch_limit')]);
        foreach($ids as $id)abort_unless(is_string($id)&&preg_match('/\A'.AssetQrPayload::ID_PATTERN.'\z/',$id),422);
        abort_unless(count($ids)===count(array_unique($ids)),422);
        $assets=Asset::query()->whereIn('id',$ids)->orderBy('id')->get();
        abort_unless($assets->count()===count($ids),404);
        return $assets;
    }
    /** Atomic batch; original per-asset consent and audit rules remain the authority. */
    public function change(array $ids,string $mode): int {
        abort_unless(in_array($mode,['enable','results','disable_results','disable'],true),422);
        $assets=$this->assets($ids);
        return DB::transaction(function()use($assets,$mode){
            $svc=app(AssetQrService::class);
            foreach($assets as $asset){
                if($mode==='enable')$svc->setPublic($asset,true);
                elseif($mode==='results'){$svc->setPublic($asset,true);$svc->setPublicResults($asset,true);}
                elseif($mode==='disable_results')$svc->setPublicResults($asset,false);
                else $svc->setPublic($asset,false);
            }
            return $assets->count();
        },3);
    }
    /** Build only already-public, currently accessible proofs. Never disclose internal token. */
    public function published(array $ids): array {
        $assets=$this->assets($ids);
        app(TenantPermissions::class)->authorize('assets.view');
        app(CommercialGate::class)->authorize('inspections.qr','read');
        $tenant=app(TenantContext::class)->id();
        abort_unless(config('inspectra-public-qr.enabled')===true && app(SubscriptionPolicy::class)->forPublicAssetQr($tenant)['view'],403);
        $rows=[];
        foreach($assets as $asset){
            $q=AssetQrIdentity::query()->where('asset_id',$asset->id)->whereNull('revoked_at')->where('public_enabled',true)->first();
            abort_unless($q&&$asset->is_active,422);
            $url=AssetQrPayload::url((string)$q->id,$q->token);
            abort_unless($url,422);
            $p=app(PublicAssetQr::class)->lookup((string)$q->id,AssetQrPayload::proof((string)$q->id,$q->token));
            abort_unless($p!==null,422);
            $rows[]=['id'=>(string)$q->id,'proof'=>AssetQrPayload::proof((string)$q->id,$q->token),'code'=>$p['code'],'name'=>$p['name'],'company'=>$p['company'],'type'=>$p['type'],'url'=>$url,'projection'=>$p];
        }
        return $rows;
    }
    public function links(array $ids): StreamedResponse {
        app(AssetRecap::class)->authorize(false,true);
        $rows=[];
        foreach($this->published($ids) as $r)$rows[]=[$r['company'],$r['code'],$r['name'],$r['type'],$r['url'],$r['projection']['resultsEnabled']?'1':'0'];
        return AssetRecap::csv('inspectra-public-links.csv',['company','asset_code','asset_name','type','public_url','public_results_enabled'],$rows);
    }
    public function history(array $ids): StreamedResponse {
        app(AssetRecap::class)->authorize(true,true);$rows=[];
        foreach($this->published($ids) as $r){
            $p=$r['projection'];abort_unless($p['resultsEnabled'],422);$page=1;
            do{
                foreach($p['history'] as $h){
                    if(count($rows)>=5000)throw ValidationException::withMessages(['assets'=>__('operations.limit')]);
                    $rows[]=[$r['company'],$r['code'],$r['name'],$r['url'],$h['date'],$h['reviewed'],$h['result'],$h['pass'],$h['fail'],$h['na']];
                }
                if(!$p['more']){abort_if($p['limited'],422);break;}
                $p=app(PublicAssetQr::class)->lookup($r['id'],$r['proof'],++$page);abort_unless($p&&$p['resultsEnabled'],422);
            }while(true);
        }
        return AssetRecap::csv('inspectra-public-history.csv',['company','asset_code','asset_name','public_url','date','reviewed','result','pass','fail','na'],$rows);
    }
    public function cards(array $ids): StreamedResponse {
        $rows=[];$writer=new Writer(new ImageRenderer(new RendererStyle(340,4),new SvgImageBackEnd()));
        foreach($this->published($ids) as $r)$rows[]=['company'=>$r['company'],'code'=>$r['code'],'name'=>$r['name'],'type'=>$r['type'],'url'=>$r['url'],'qr'=>base64_encode($writer->writeString($r['url']))];
        $html=view('inspectra.public-qr-batch',compact('rows'))->render();
        return response()->streamDownload(fn()=>print($html),'inspectra-public-qr.html',['Content-Type'=>'text/html; charset=UTF-8','Cache-Control'=>'private, no-store']);
    }
}
