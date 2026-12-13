<?php
namespace App\Services;
use App\Models\Asset;
use App\Tenancy\TenantPermissions;
use Illuminate\Validation\ValidationException;
final class AssetQrLabels {
    private const DIMENSIONS = ['30x30'=>[30,30], '40x50'=>[40,50], '50x70'=>[50,70], '70x100'=>[70,100]];
    public static function sizes(): array { return ['30x30'=>'30 × 30 mm','40x50'=>'40 × 50 mm','50x70'=>'50 × 70 mm','70x100'=>'70 × 100 mm']; }
    public function render(iterable $assets, string $size, bool $singlePage = false): string {
        app(TenantPermissions::class)->authorize('assets.manage'); app(\App\Services\Saas\CommercialGate::class)->authorize('inspections.qr', 'read');
        if (!isset(self::DIMENSIONS[$size])) throw ValidationException::withMessages(['size'=>'Invalid label size.']);
        [$width,$height] = self::DIMENSIONS[$size];
        $labels=[]; $seen=[]; $renderer=app(AssetQrRenderer::class);
        foreach ($assets as $asset) {
            if (!$asset instanceof Asset) throw new \InvalidArgumentException('Expected asset.');
            if (isset($seen[$asset->getKey()])) continue;
            if (count($labels)>=100) throw ValidationException::withMessages(['assets'=>'Maximum 100 labels per batch.']);
            $svg=$renderer->render($asset);
            $fresh=Asset::query()->with('area')->findOrFail($asset->getKey());
            $labels[]=['code'=>$fresh->code,'name'=>$fresh->name,'area'=>$fresh->area?->name ?? '', 'qr'=>base64_encode($svg)];
            $seen[$asset->getKey()]=true;
        }
        if (!$labels) throw ValidationException::withMessages(['assets'=>'Select at least one asset with a QR identity.']);
        return view('inspectra.qr-labels',compact('labels','width','height','singlePage'))->render();
    }
}
