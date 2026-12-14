<?php
namespace App\Services;
use App\Models\{Asset,Tenant};
use App\Tenancy\{TenantContext,TenantPermissions};
use App\Support\Ui\TenantBrandingAssets;
use Illuminate\Validation\ValidationException;
final class AssetQrLabels {
    private const DIMENSIONS = ['30x30'=>[30,30], '40x50'=>[40,50], '50x70'=>[50,70], '70x100'=>[70,100]];
    public static function sizes(): array { return ['30x30'=>'30 × 30 mm','40x50'=>'40 × 50 mm','50x70'=>'50 × 70 mm','70x100'=>'70 × 100 mm']; }
    private function branding(): array {
        $tenant = app(TenantContext::class)->id();
        $name = Tenant::query()->whereKey($tenant)->value('name');
        $png = app(TenantBrandingAssets::class)->image('logo');
        $logo = null;
        // Resize the existing validated PNG, once per document; keep printable labels self-contained.
        if (is_string($png) && ($src=@imagecreatefromstring($png))) {
            $scale=min(1,240/imagesx($src),120/imagesy($src));
            $width=max(1,(int)round(imagesx($src)*$scale)); $height=max(1,(int)round(imagesy($src)*$scale));
            $dest=imagecreatetruecolor($width,$height);
            if ($dest) {
                imagealphablending($dest,false); imagesavealpha($dest,true);
                imagefill($dest,0,0,imagecolorallocatealpha($dest,0,0,0,127));
                if (imagecopyresampled($dest,$src,0,0,0,0,$width,$height,imagesx($src),imagesy($src))) {
                    ob_start(); try { $ok=imagepng($dest); $bytes=ob_get_contents(); } finally { ob_end_clean(); }
                    if ($ok && is_string($bytes) && strlen($bytes)<=150000) $logo=base64_encode($bytes);
                }
            }
        }
        return ['company'=>(string)$name,'logo'=>$logo];
    }
    private function label(Asset $asset, ?array &$branding): array {
        // Renderer preserves existing manage + commercial + active asset checks.
        $qr=app(AssetQrRenderer::class)->cardQr($asset);
        $fresh=Asset::query()->with(['area.floor.building.site','type'])->findOrFail($asset->getKey());
        $branding ??= $this->branding();
        return $qr + $branding + [
            'code'=>$fresh->code,'name'=>$fresh->name,'type'=>$fresh->type?->name ?? '',
            'site'=>$fresh->area?->floor?->building?->site?->name ?? '',
            'building'=>$fresh->area?->floor?->building?->name ?? '',
            'floor'=>$fresh->area?->floor?->name ?? '',
            'area'=>$fresh->area?->name ?? '',
        ];
    }
    public function preview(Asset $asset): array {
        $branding=null;
        return $this->label($asset,$branding);
    }
    public function render(iterable $assets, string $size, bool $singlePage = false): string {
        app(TenantPermissions::class)->authorize('assets.manage'); app(\App\Services\Saas\CommercialGate::class)->authorize('inspections.qr', 'read');
        if (!isset(self::DIMENSIONS[$size])) throw ValidationException::withMessages(['size'=>'Invalid label size.']);
        [$width,$height] = self::DIMENSIONS[$size];
        $labels=[]; $seen=[]; $branding=null;
        foreach ($assets as $asset) {
            if (!$asset instanceof Asset) throw new \InvalidArgumentException('Expected asset.');
            if (isset($seen[$asset->getKey()])) continue;
            if (count($labels)>=100) throw ValidationException::withMessages(['assets'=>'Maximum 100 labels per batch.']);
            $labels[]=$this->label($asset,$branding);
            $seen[$asset->getKey()]=true;
        }
        if (!$labels) throw ValidationException::withMessages(['assets'=>'Select at least one asset with a QR identity.']);
        return view('inspectra.qr-labels',compact('labels','width','height','singlePage'))->render();
    }
}
