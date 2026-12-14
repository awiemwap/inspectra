<?php
namespace App\Services;
use App\Models\{Asset,AssetQrIdentity};
use App\Tenancy\{TenantContext,TenantPermissions};
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
final class AssetQrService {
    public function issue(Asset $asset): AssetQrIdentity {
        app(TenantPermissions::class)->authorize('assets.manage'); app(\App\Services\Saas\CommercialGate::class)->authorize('inspections.qr', 'write');
        $tenant = app(TenantContext::class)->id();
        if ((string)$asset->tenant_id !== $tenant) throw new AuthorizationException('Cross-tenant QR issuance denied.');
        return DB::transaction(function () use ($asset) {
            $fresh = Asset::query()->lockForUpdate()->findOrFail($asset->getKey());
            app(TenantPermissions::class)->authorize('assets.manage'); app(\App\Services\Saas\CommercialGate::class)->authorize('inspections.qr', 'write');
            if (!$fresh->is_active) throw new AuthorizationException('Inactive asset.');
            $existing = AssetQrIdentity::query()->where('asset_id',$fresh->id)->first();
            if ($existing) {
                if ($existing->revoked_at) throw new AuthorizationException('QR revoked; regenerate explicitly.');
                return $existing;
            }
            $identity = new AssetQrIdentity();
            $identity->asset_id = $fresh->id;
            $identity->token = bin2hex(random_bytes(32));
            $identity->saveOrFail();
            return $identity;
        }, 3);
    }
    public function resolve(string $payload): Asset {
        app(TenantPermissions::class)->authorize('assets.view'); app(\App\Services\Saas\CommercialGate::class)->authorize('inspections.qr', 'read');
        $parsed = AssetQrPayload::parse($payload);
        abort_unless($parsed,404);
        $query = AssetQrIdentity::query()->whereNull('revoked_at');
        $identity = ($parsed['kind'] === 'legacy' ? $query->where('token',$parsed['token']) : $query->whereKey($parsed['id']))->firstOrFail();
        abort_unless(AssetQrPayload::matches($parsed, (string)$identity->id, $identity->token),404);
        return Asset::query()->where('is_active',true)->findOrFail($identity->asset_id);
    }
    public function setPublic(Asset $asset, bool $enabled): void {
        $permissions = app(TenantPermissions::class);
        abort_unless($permissions->roleAllows('tenant.settings'),403);
        $tenant = app(TenantContext::class)->id();
        abort_unless((string)$asset->tenant_id === $tenant,403);
        DB::transaction(function () use ($asset,$enabled,$permissions,$tenant) {
            $fresh = Asset::query()->lockForUpdate()->findOrFail($asset->id);
            abort_unless($permissions->roleAllows('tenant.settings') && app(TenantContext::class)->id() === $tenant,403);
            $qr = AssetQrIdentity::query()->where('asset_id',$fresh->id)->lockForUpdate()->firstOrFail();
            if ($enabled) {
                $permissions->authorize('assets.manage');
                app(\App\Services\Saas\CommercialGate::class)->authorize('inspections.qr','write');
                abort_unless(config('inspectra-public-qr.enabled') === true && $fresh->is_active && !$qr->revoked_at && AssetQrPayload::url((string)$qr->id,$qr->token) !== null,403);
            }
            if ((bool)$qr->public_enabled === $enabled && ($enabled || !$qr->public_results_enabled)) return;
            $qr->public_enabled = $enabled;
            if (!$enabled) $qr->public_results_enabled = false;
            $qr->saveOrFail();
            DB::table('asset_qr_events')->insert(['id'=>(string)\Illuminate\Support\Str::ulid(),'tenant_id'=>$tenant,'asset_id'=>$fresh->id,'user_id'=>auth()->id(),'event'=>$enabled?'public_enabled':'public_disabled','previous_token_hash'=>hash('sha256',$qr->token),'created_at'=>now()]);
        },3);
    }
    /** Explicit Owner consent for the broader, one-year, outcome-only public projection. */
    public function setPublicResults(Asset $asset, bool $enabled): void {
        $permissions = app(TenantPermissions::class);
        abort_unless($permissions->roleAllows('tenant.settings'),403);
        $tenant = app(TenantContext::class)->id();
        abort_unless((string)$asset->tenant_id === $tenant,403);
        DB::transaction(function () use ($asset,$enabled,$permissions,$tenant) {
            $fresh = Asset::query()->lockForUpdate()->findOrFail($asset->id);
            abort_unless($permissions->roleAllows('tenant.settings') && app(TenantContext::class)->id() === $tenant,403);
            $qr = AssetQrIdentity::query()->where('asset_id',$fresh->id)->lockForUpdate()->firstOrFail();
            if ($enabled) {
                $permissions->authorize('assets.manage');
                $gate=app(\App\Services\Saas\CommercialGate::class);
                $gate->authorize('inspections.qr','write');
                $gate->authorize('inspections.execute','read');
                abort_unless(config('inspectra-public-qr.enabled') === true && $fresh->is_active && $qr->public_enabled && !$qr->revoked_at && AssetQrPayload::url((string)$qr->id,$qr->token) !== null,403);
            }
            if ((bool)$qr->public_results_enabled === $enabled) return;
            $qr->public_results_enabled = $enabled;
            $qr->saveOrFail();
            DB::table('asset_qr_events')->insert(['id'=>(string)\Illuminate\Support\Str::ulid(),'tenant_id'=>$tenant,'asset_id'=>$fresh->id,'user_id'=>auth()->id(),'event'=>$enabled?'results_enabled':'results_disabled','previous_token_hash'=>hash('sha256',$qr->token),'created_at'=>now()]);
        },3);
    }
    public function revoke(Asset $asset): AssetQrIdentity { return $this->change($asset,false); }
    public function regenerate(Asset $asset): AssetQrIdentity { return $this->change($asset,true); }
    private function change(Asset $asset, bool $rotate): AssetQrIdentity {
        app(TenantPermissions::class)->authorize('assets.manage'); app(\App\Services\Saas\CommercialGate::class)->authorize('inspections.qr', 'write');
        $tenant = app(TenantContext::class)->id();
        abort_unless((string)$asset->tenant_id === $tenant,403);
        return DB::transaction(function () use ($asset,$rotate,$tenant) {
            $fresh = Asset::query()->lockForUpdate()->findOrFail($asset->id);
            app(TenantPermissions::class)->authorize('assets.manage'); app(\App\Services\Saas\CommercialGate::class)->authorize('inspections.qr', 'write');
            if ($rotate && !$fresh->is_active) throw new AuthorizationException('Inactive asset.');
            $q = AssetQrIdentity::query()->where('asset_id',$fresh->id)->lockForUpdate()->firstOrFail();
            if (!$rotate && $q->revoked_at) return $q;
            DB::table('asset_qr_events')->insert(['id'=>(string)\Illuminate\Support\Str::ulid(),'tenant_id'=>$tenant,'asset_id'=>$fresh->id,'user_id'=>auth()->id(),'event'=>$rotate?'regenerated':'revoked','previous_token_hash'=>hash('sha256',$q->token),'created_at'=>now()]);
            if ($rotate) { $q->token=bin2hex(random_bytes(32)); $q->revoked_at=null; }
            else $q->revoked_at=now();
            // Rotated/revoked identities need fresh consent to broaden their public disclosure.
            $q->public_results_enabled=false;
            $q->saveOrFail(); return $q;
        },3);
    }
}
