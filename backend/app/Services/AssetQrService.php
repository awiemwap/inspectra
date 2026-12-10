<?php
namespace App\Services;
use App\Models\{Asset,AssetQrIdentity};
use App\Tenancy\{TenantContext,TenantPermissions};
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
final class AssetQrService {
    public function issue(Asset $asset): AssetQrIdentity {
        app(TenantPermissions::class)->authorize('assets.manage');
        $tenant = app(TenantContext::class)->id();
        if ((string)$asset->tenant_id !== $tenant) throw new AuthorizationException('Cross-tenant QR issuance denied.');
        return DB::transaction(function () use ($asset) {
            $fresh = Asset::query()->lockForUpdate()->findOrFail($asset->getKey());
            app(TenantPermissions::class)->authorize('assets.manage');
            if (!$fresh->is_active) throw new AuthorizationException('Inactive asset.');
            $existing = AssetQrIdentity::query()->where('asset_id',$fresh->id)->first();
            if ($existing) return $existing;
            $identity = new AssetQrIdentity();
            $identity->asset_id = $fresh->id;
            $identity->token = bin2hex(random_bytes(32));
            $identity->saveOrFail();
            return $identity;
        }, 3);
    }
}
