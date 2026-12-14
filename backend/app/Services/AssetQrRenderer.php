<?php
namespace App\Services;
use App\Models\{Asset,AssetQrIdentity};
use App\Tenancy\{TenantContext,TenantPermissions};
use Illuminate\Auth\Access\AuthorizationException;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Renderer\GDLibRenderer;
use BaconQrCode\Writer;
final class AssetQrRenderer {
    public function identity(Asset $asset): ?AssetQrIdentity {
        app(TenantPermissions::class)->authorize('assets.manage'); app(\App\Services\Saas\CommercialGate::class)->authorize('inspections.qr', 'read');
        if ((string)$asset->tenant_id !== app(TenantContext::class)->id()) throw new AuthorizationException('Cross-tenant QR access denied.');
        $fresh = Asset::query()->findOrFail($asset->getKey());
        if (!$fresh->is_active) throw new AuthorizationException('Inactive asset.');
        return AssetQrIdentity::query()->where('asset_id',$fresh->id)->whereNull('revoked_at')->first();
    }
    public function render(Asset $asset, string $format = 'svg'): string {
        $identity = $this->identity($asset);
        abort_unless($identity,404);
        return $this->encode($identity, $format);
    }
    /** One authorized identity snapshot for card/label and its corresponding URL. */
    public function cardQr(Asset $asset): array {
        $identity = $this->identity($asset);
        abort_unless($identity,404);
        return [
            'qr'=>base64_encode($this->encode($identity,'svg')),
            'url'=>AssetQrPayload::url((string)$identity->id,$identity->token),
            'public_enabled'=>(bool)$identity->public_enabled && config('inspectra-public-qr.enabled') === true,
        ];
    }
    private function encode(AssetQrIdentity $identity, string $format): string {
        $payload = AssetQrPayload::render((string)$identity->id, $identity->token);
        $renderer = match($format) {
            'svg' => new ImageRenderer(new RendererStyle(400,4),new SvgImageBackEnd()),
            'png' => new GDLibRenderer(400,4),
            default => throw new \InvalidArgumentException('Unsupported QR format.'),
        };
        return (new Writer($renderer))->writeString($payload);
    }
}
